<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MenuBadge;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $price
 * @property string|null $image_path
 * @property MenuBadge|null $badge
 * @property bool $is_available
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'image_path',
        'badge',
        'is_available',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'badge' => MenuBadge::class,
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function imageUrl(): string
    {
        if ($this->image_path) {
            $path = ltrim($this->image_path, '/');

            return asset(str_starts_with($path, 'images/') || str_starts_with($path, 'storage/')
                ? $path
                : 'storage/'.$path);
        }

        // Seeded products can have different IDs across installations.
        $photo = match ($this->slug) {
            'kopi-susu-gula-aren' => 1,
            'salted-caramel-latte' => 2,
            'vanilla-oat-cream-latte' => 3,
            'americano' => 4,
            'caffe-latte' => 5,
            'cappuccino' => 6,
            'uji-matcha-latte' => 7,
            'signature-dark-chocolate' => 8,
            'butter-croissant' => 9,
            'pain-au-chocolat' => 10,
            'salted-caramel-mocha' => 11,
            'espresso-macchiato' => 12,
            'vanilla-oat-matcha' => 13,
            'croissant-cokelat' => 14,
            default => null,
        };

        $path = "images/menu/menu-{$photo}.jpg";

        return asset($photo !== null && is_file(public_path($path)) ? $path : 'images/dummy-coffee.svg');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<ModifierGroup, $this>
     */
    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'menu_item_modifier_group')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /**
     * @return HasMany<MenuItemIngredient, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(MenuItemIngredient::class);
    }

    /**
     * @return BelongsToMany<Ingredient, $this>
     */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'menu_item_ingredients')
            ->withPivot('quantity')
            ->withTimestamps();
    }
}
