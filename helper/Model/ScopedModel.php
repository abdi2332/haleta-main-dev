<?php

namespace Helper\Model;

use Helper\Permission\ScopeBasedQuery;
use Helper\Traits\JsonbTrait;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScopedModel extends Model {
    use ModelTrait, ScopeBasedQuery,
        JsonbTrait, HasFactory;

    /**
     * The name of the global scope
     * scopeBasedQuery
     *
     * @var string
     */
    public const SCOPE_BASED_QUERY = 'scopeBasedQuery';

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void {
        $forcedConstantName = get_class(new static()) . "::FORCE_SCOPE_BASED_QUERY";
        $isScopeForced = defined($forcedConstantName) && constant($forcedConstantName) == true;
        if ($isScopeForced) {
            static::addGlobalScope(static::SCOPE_BASED_QUERY, function (Builder $query) {
                $query->applyRoleBasedQuery();
            });
        }

        parent::booted();
    }

    /**
     * Applies the withoutGlobalScope directive
     * to the whole query
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithoutScopeBasedQuery(Builder $query): Builder {
        return $query->withoutGlobalScope(static::SCOPE_BASED_QUERY);
    }
}