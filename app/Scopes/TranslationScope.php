<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Modules\TranslationManager\App\Models\TranslatableField;
use Modules\TranslationManager\App\Models\Language;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Facades\Filament;
class TranslationScope implements Scope
{
    protected static $languageId;
    protected static $tableIds = [];
    protected static $fieldIds = [];

    public function apply(Builder $builder, Model $model)
    {
        try {
            if (app()->runningInConsole() || Filament::isServing()) {
                return;
            }

            $tableName = $model->getTable();

            if (!Schema::hasTable('translatable_fields') || !Schema::hasTable('languages')) {
                return;
            }

            $activeLanguage = Language::where('is_active', true)->first();
            $languageId = $activeLanguage ? $activeLanguage->language_id : 'en';

            $translatableFields = TranslatableField::whereHas('translatableTable', function ($query) use ($tableName) {
                $query->where('table_name', $tableName);
            })->pluck('field_name')->toArray();

            if (empty($translatableFields)) {
                return;
            }

            if (!Schema::hasTable('translations') || !Schema::hasTable('translatable_tables')) {
                return;
            }

            $tableId = DB::table('translatable_tables')
                ->where('table_name', $tableName)
                ->value('table_id');

            if (!$tableId) {
                return;
            }

            $fieldIds = DB::table('translatable_fields')
                ->whereIn('field_name', $translatableFields)
                ->pluck('field_id')
                ->toArray();

            if (empty($fieldIds)) {
                return;
            }

            $builder->leftJoin('translations as t', function ($join) use ($tableName, $languageId, $tableId, $fieldIds) {
                $join->on("{$tableName}.id", '=', 't.record_id')
                    ->where('t.table_id', $tableId)
                    ->where('t.language_id', $languageId)
                    ->whereIn('t.field_id', $fieldIds);
            });

            $builder->select("{$tableName}.*");

            foreach ($translatableFields as $field) {
                if (Schema::hasColumn($tableName, $field)) {
                    $builder->addSelect(DB::raw("COALESCE(
                        (SELECT t2.translated_text FROM translations as t2 
                         INNER JOIN translatable_fields as tf ON tf.field_id = t2.field_id 
                         WHERE t2.record_id = {$tableName}.id 
                         AND t2.language_id = '{$languageId}' 
                         AND t2.table_id = {$tableId} 
                         AND tf.field_name = '{$field}' 
                         LIMIT 1),
                        {$tableName}.{$field}
                    ) as {$field}"));
                }
            }

            $builder->distinct();

        } catch (\Exception $e) {
            Log::error('Translation scope error: ' . $e->getMessage());
        }
    }

    protected function getLanguageId()
    {
        if (self::$languageId) {
            return self::$languageId;
        }

        $activeLanguage = Language::where('is_active', true)->first();
        if ($activeLanguage) {
            return self::$languageId = $activeLanguage->language_id;
        }

        $defaultLanguage = Language::where('is_default', true)->first();
        return self::$languageId = $defaultLanguage ? $defaultLanguage->language_id : 'en';
    }

    protected function getTableId($tableName)
    {
        if (isset(self::$tableIds[$tableName])) {
            return self::$tableIds[$tableName];
        }

        return self::$tableIds[$tableName] = DB::table('translatable_tables')
            ->where('table_name', $tableName)
            ->value('table_id');
    }

    protected function getFieldIds(array $translatableFields)
    {
        $key = md5(implode(',', $translatableFields));
        if (isset(self::$fieldIds[$key])) {
            return self::$fieldIds[$key];
        }

        return self::$fieldIds[$key] = DB::table('translatable_fields')
            ->whereIn('field_name', $translatableFields)
            ->pluck('field_id')
            ->toArray();
    }
}
