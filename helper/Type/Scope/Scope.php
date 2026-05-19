<?php

namespace Helper\Type\Scope;

use Helper\Type\Type;
use Illuminate\Support\Str;
use Translation\BackLang;

class Scope extends Type {
    public static $id;
    public static $name;

    public const TYPES = [
        ScopeRoot::class, ScopeBusinessGroup::class, ScopeOrganization::class,
        ScopeBranch::class, ScopeBranchShop::class,
    ];

    /**
     * The model associated with
     * the current scope
     *
     * @var string|null
     */
    public static $model = null;

    /**
     * The parent scope of
     * the current scope
     *
     * @return string|null
     */
    public static $parentScope = null;

    /**
     * The possible descendants for
     * the current scope
     *
     * @var array<int, string>
     */
    public static $descendants = [];

    /**
     * Returns the scope model
     *
     * @return string|null
     */
    public static function getModel(): string|null {
        return static::$model;
    }

    /**
     * Checks if the current
     * scope has a model
     *
     * @return bool
     */
    public static function hasModel(): bool {
        return static::getModel() !== null;
    }

    /**
     * Checks if the current
     * scope has descendants
     *
     * @return bool
     */
    public static function hasDescendants(): bool {
        return count(static::getDescendants()) != 0;
    }

    /**
     * Returns the current scope
     * Parent scope
     *
     * @return string|null
     */
    public static function getParentScope(): string|null {
        return static::$parentScope;
    }

    /**
     * Returns the possible descendants
     * of the current Scope
     *
     * @return array<int, string>
     */
    public static function getDescendants(): array {
        return static::$descendants;
    }

    /**
     * Return the first direct
     * descendant of the
     * current scope
     *
     * @return string|null
     */
    public static function directDescendant(): string|null {
        return static::$descendants[0] ?? null;
    }


    /**
     * Return the first direct
     * descendant of the
     * current scope that have a model
     *
     * @return string|null
     */
    public static function directDescendantWithModel(): string|null {
        foreach (static::getDescendants() as $descendant) {
            if ($descendant::getModel()) {
                return $descendant;
            }
        }

        return null;
    }

    /**
     * Returns the parent relation key
     * of the current scope
     *
     * @return string|false
     */
    public static function parentModelRelationKey(): string|false {
        $scopeParent = static::getParentScope();
        if (!$scopeParent) {
            return false;
        }

        $parentRelationKey = $scopeParent::relationKey();
        if (!$parentRelationKey) {
            return false;
        }

        $parentRelationKey = Str::snake($parentRelationKey);
        return $parentRelationKey . '_id';
    }

    /**
     * Return the relationship key for
     * the current scope
     *
     * @return string|false
     */
    public static function relationKey(): string|false {
        $model = static::getModel();
        if (!$model) {
            return false;
        }

        return Str::camel(class_basename($model));
    }

    /**
     * Return the model relationship key for
     * the current scope
     *
     * @return string|false
     */
    public static function modelRelationKey(): string|false {
        $model = static::getModel();
        if (!$model) {
            return false;
        }

        $relationKey = Str::snake(class_basename($model));
        return $relationKey . '_id';
    }

    /**
     * Returns scopes without model
     *
     * @return array<int, mixed>
     */
    public static function scopesWithoutModel(): array {
        $scopes = [];
        foreach (static::getTypes() as $typeClass) {
            if ($typeClass::getModel() != null) {
                continue;
            }

            array_push($scopes, $typeClass);
        }

        return $scopes;
    }

    /**
     * Returns id
     * of the current scope
     * @return int
     */
    public static function getId(): int {
        return static::$id;
    }

    /**
     * Return the first direct
     * descendant model of the
     * current scope
     *
     * @return string|null
     */
    public static function directDescendantModel(): string|null {
        $descendant = static::$descendants[0] ?? null;
        if (!$descendant) {
            return null;
        }
        return $descendant::getModel();
    }

    /**
     * Returns an array of Descendant arrays
     * containing id and name of the scopes
     *
     * @return array<int, array<string, int|string>>
     */
    public static function descendantIdAndName(): array {
        $descendants = [];
        foreach (static::getDescendants() as $descendant) {
            array_push($descendants, [
                'id' => $descendant::id(),
                'name' => BackLang::get($descendant::name()),
            ]);
        }
        return $descendants;
    }

    /**
     * Returns an array containing
     * id and name of the current scope
     *
     * @return array<string, int|string>
     */
    public static function scopeIdAndName(): array {
        return [
            'id' => static::id(),
            'name' => BackLang::get(static::name()),
            'has_descendants' => count(static::getDescendants()) > 0 ? true : false,
            'has_model' => static::getModel() != null ? true : false,
        ];
    }

    /**
     * Returns current scope name
     *
     *
     * @return string, string
     */
    public static function scopeName(): string {
        return BackLang::get(static::name());
    }

}
