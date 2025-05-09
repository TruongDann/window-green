<?php
namespace App\Traits;

use App\Scopes\TranslationScope;

trait TranslatableTrait
{
    /**
     * Boot the trait.
     * 
     * @return void
     */
    public static function bootTranslatableTrait()
    {
        static::addGlobalScope(new TranslationScope);
    }
    
    /**
     * Get a new query builder without the translation scope applied.
     * 
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function withoutTranslation()
    {
        return static::withoutGlobalScope(TranslationScope::class);
    }
}