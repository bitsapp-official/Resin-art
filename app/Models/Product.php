<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'sale_price',
        'category_id',
        'collection_id',
        'images',
        'video_path',
        'video_url',
        'video_thumbnail',
        'inventory_type',
        'stock',
        'low_stock_threshold',
        'status',
        'is_featured',
        'is_new',
        'is_bestseller',
        'attributes',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'images' => 'array',
        'attributes' => 'array',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_bestseller' => 'boolean',
        'stock' => 'integer',
        'low_stock_threshold' => 'integer',
    ];

    public function getImagesAttribute($value): array
    {
        $rawImages = is_string($value) ? (json_decode($value, true) ?: []) : (array) ($value ?? []);
        // Strictly filter out any color photos that might have been stored in the images column
        $rawImages = array_values(array_filter($rawImages, function ($img) {
            return !empty($img) && is_string($img) && !str_starts_with(ltrim($img, '/'), 'products/colors/');
        }));

        // In Filament Admin Panel and Livewire admin updates, return raw storage paths of actual generic images ONLY.
        // Never bleed color-specific photos into the generic images uploader!
        if ((function_exists('filament') && filament()->isServing()) || request()->is('admin*') || request()->routeIs('filament.*') || request()->is('livewire/*')) {
            return $rawImages;
        }

        // On customer-facing frontend, if generic images column is empty, fall back to all images from color_galleries
        $images = $rawImages;
        if (empty($images)) {
            $attrs = $this->jewellery_attributes;
            $colorData = !empty($attrs['color_images']) && is_array($attrs['color_images']) ? $attrs['color_images'] : [];
            $firstColor = $this->metal_colors[0] ?? 'Yellow Gold';
            if (!empty($colorData[$firstColor])) {
                $list = is_array($colorData[$firstColor]) ? $colorData[$firstColor] : [$colorData[$firstColor]];
                foreach ($list as $f) {
                    if (!empty($f) && is_string($f)) $images[] = $f;
                }
            }
            foreach ($colorData as $cName => $val) {
                if ($cName === $firstColor) continue;
                $list = is_array($val) ? $val : [$val];
                foreach ($list as $f) {
                    if (!empty($f) && is_string($f)) $images[] = $f;
                }
            }
            $images = array_values(array_unique(array_filter($images)));
        }

        // On customer-facing frontend, return web asset URLs (auto-upgrading to WebP when available)
        return array_values(array_filter(array_map(function ($img) {
            if (empty($img)) return '';
            $url = $img;
            if (!str_starts_with($img, 'http://') && !str_starts_with($img, 'https://') && !str_starts_with($img, '/')) {
                $url = asset('storage/' . $img);
            }
            $path = parse_url($url, PHP_URL_PATH);
            if ($path && str_starts_with($path, '/storage/')) {
                $relPath = substr($path, strlen('/storage/'));
                $webpRelPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $relPath);
                if (file_exists(storage_path('app/public/' . $webpRelPath))) {
                    return asset('storage/' . $webpRelPath);
                }
            }
            return $url;
        }, $images)));
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        // 1. Check if first metal color (e.g. Yellow Gold) has an image
        $colorImages = $this->color_images;
        if (!empty($colorImages)) {
            $firstColor = $this->metal_colors[0] ?? 'Yellow Gold';
            if (!empty($colorImages[$firstColor])) {
                return $colorImages[$firstColor];
            }
            $first = reset($colorImages);
            if (!empty($first)) {
                return is_string($first) ? $first : reset($first);
            }
        }

        // 2. Fall back to images array
        $images = $this->images;
        return !empty($images) ? $images[0] : null;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->primary_image_url;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function getAverageRatingAttribute(): float
    {
        $avg = $this->reviews()->avg('rating');
        return $avg ? round($avg, 1) : 5.0;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    // Accessors for Dynamic Jewelry Pricing Matrix
    public function getBaseGoldWeightAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        if (isset($attrs['base_gold_weight']) && is_numeric($attrs['base_gold_weight']) && (float)$attrs['base_gold_weight'] > 0) {
            return (float) $attrs['base_gold_weight'];
        }
        if (isset($attrs['gold_weight_grams']) && is_numeric($attrs['gold_weight_grams']) && (float)$attrs['gold_weight_grams'] > 0) {
            return (float) $attrs['gold_weight_grams'];
        }
        // Auto-extract from size_variants if available (Size 12 benchmark preferred, else first valid weight)
        if (!empty($attrs['size_variants']) && is_array($attrs['size_variants'])) {
            foreach ($attrs['size_variants'] as $sv) {
                if (($sv['size'] ?? '') === 'Size 12' && !empty($sv['weight_grams']) && (float)$sv['weight_grams'] > 0) {
                    return (float) $sv['weight_grams'];
                }
            }
            foreach ($attrs['size_variants'] as $sv) {
                if (!empty($sv['weight_grams']) && (float)$sv['weight_grams'] > 0) {
                    return (float) $sv['weight_grams'];
                }
            }
        }
        if (!empty($attrs['gold_weight']) && preg_match('/([\d\.]+)/', (string) $attrs['gold_weight'], $m)) {
            return (float) $m[1];
        }
        return 0.0;
    }

    public function getMakingChargePerGramAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        if (isset($attrs['making_charge_per_gram']) && is_numeric($attrs['making_charge_per_gram'])) {
            return (float) $attrs['making_charge_per_gram'];
        }
        if (isset($attrs['making_charge']) && is_numeric($attrs['making_charge'])) {
            return (float) $attrs['making_charge'];
        }
        return 0.0;
    }

    /**
     * Normalize `attributes.center_carat_side_map` into canonical float-keyed map:
     * ['1.000' => 0.50, '5.000' => 0.25].
     */
    public function getNormalizedCenterSideWeightsAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        $rawMap = $attrs['center_carat_side_map'] ?? null;
        if (!is_array($rawMap) || empty($rawMap)) {
            return [];
        }

        $normalized = [];
        foreach ($rawMap as $key => $entry) {
            $centerRaw = null;
            $sideRaw = null;

            if (is_array($entry)) {
                $centerRaw = $entry['center_carat'] ?? $entry['center'] ?? null;
                $sideRaw = $entry['side_carat'] ?? $entry['side'] ?? null;
            } else {
                $centerRaw = $key;
                $sideRaw = $entry;
            }

            if ($centerRaw === null || $centerRaw === '' || $sideRaw === null || $sideRaw === '') {
                continue;
            }

            $centerCt = is_numeric($centerRaw)
                ? (float) $centerRaw
                : (preg_match('/([\d\.]+)/', (string) $centerRaw, $m) ? (float) $m[1] : 0.0);

            if ($centerCt <= 0) {
                continue;
            }

            $sideCt = is_numeric($sideRaw)
                ? max(0.0, (float) $sideRaw)
                : (preg_match('/([\d\.]+)/', (string) $sideRaw, $m) ? max(0.0, (float) $m[1]) : null);

            if ($sideCt === null) {
                continue;
            }

            $canonicalKey = sprintf('%.3f', round($centerCt, 3));
            $normalized[$canonicalKey] = round($sideCt, 3);
        }

        return $normalized;
    }

    /**
     * Resolve effective Side/Pavé diamond weight (ct) for a given Center Stone carat,
     * honoring per-center overrides when configured and falling back to fixed side weight.
     */
    public function resolveSideDiamondCaratForCenter(?float $centerCarat = null): float
    {
        $map = $this->normalized_center_side_weights;
        if ($centerCarat !== null && $centerCarat > 0 && !empty($map)) {
            $key = sprintf('%.3f', round($centerCarat, 3));
            if (array_key_exists($key, $map)) {
                return (float) $map[$key];
            }
        }

        return $this->side_diamond_carat_weight;
    }

    public function getSideDiamondCaratWeightAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        $raw = $attrs['side_diamond_carat'] ?? null;
        if ($raw !== null && $raw !== '') {
            if (is_numeric($raw)) {
                return max(0.0, (float) $raw);
            }
            if (preg_match('/([\d\.]+)/', (string) $raw, $m)) {
                return max(0.0, (float) $m[1]);
            }
        }
        return 0.0;
    }

    public function getSideDiamondFixedValueAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        $raw = $attrs['side_diamond_value'] ?? null;
        if ($raw !== null && is_numeric($raw)) {
            return max(0.0, (float) $raw);
        }
        return 0.0;
    }

    public function getTotalDiamondCaratWeightAttribute(): float
    {
        $centerCt = $this->diamond_carat_weight;
        $sideCt = $this->resolveSideDiamondCaratForCenter($centerCt > 0 ? $centerCt : null);
        return round($centerCt + $sideCt, 3);
    }

    public function getDiamondStoneValueAttribute(): float
    {
        $centerCt = $this->diamond_carat_weight;
        $sideCt = $this->resolveSideDiamondCaratForCenter($centerCt > 0 ? $centerCt : null);
        $sideFixed = $this->side_diamond_fixed_value;

        if ($centerCt > 0 || $sideCt > 0 || $sideFixed > 0) {
            $clarities = $this->diamond_clarities;
            $firstClarity = !empty($clarities) ? $clarities[0] : 'VVS1';
            $breakdown = \App\Services\BullionPricingService::calculateDiamondBreakdown(
                $centerCt > 0 ? $centerCt : null,
                $firstClarity,
                null,
                $sideCt > 0 ? $sideCt : null,
                $sideFixed > 0 ? $sideFixed : null
            );
            return $breakdown['total_value'];
        }

        $attrs = $this->jewellery_attributes;
        if (isset($attrs['diamond_stone_value']) && is_numeric($attrs['diamond_stone_value'])) {
            return (float) $attrs['diamond_stone_value'];
        }
        if (isset($attrs['diamond_value']) && is_numeric($attrs['diamond_value'])) {
            return (float) $attrs['diamond_value'];
        }
        return 0.0;
    }

    public function getProfitMarginPercentAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        if (isset($attrs['profit_margin_percent']) && is_numeric($attrs['profit_margin_percent'])) {
            return (float) $attrs['profit_margin_percent'];
        }
        return 0.0;
    }

    /**
     * Metallurgical density multiplier:
     * 14K / 14KT = 1.000 (Base density anchor)
     * 18K / 18KT = 1.185 (+18.5% weight due to metal density)
     * 22K / 22KT = 1.365 (+36.5% weight due to metal density)
     */
    public function getDensityMultiplier(?string $purity): float
    {
        if (empty($purity)) {
            return 1.185;
        }

        $p = strtolower(trim($purity));
        if (str_contains($p, 'silver') || str_contains($p, '925')) {
            return 1.000;
        }
        if (str_contains($p, '10k')) {
            return 0.885;
        }
        if (str_contains($p, '14k')) {
            return 1.000;
        }
        if (str_contains($p, '22k')) {
            return 1.365;
        }
        // Default to 18KT benchmark
        return 1.185;
    }

    /**
     * Ring size scaling multiplier:
     * Formula: 1 + (($size - 12) * 0.015) [Increases/decreases weight by 1.5% per size step from Size 12].
     */
    public function getSizeMultiplier(?string $size): float
    {
        if (empty($size)) {
            return 1.000;
        }

        // Extract numeric size value (e.g. "Size 14" -> 14, "14" -> 14, "Size 12.5" -> 12.5)
        if (preg_match('/([\d\.]+)/', $size, $matches)) {
            $numericSize = (float) $matches[1];
            // If it's a realistic ring size (typically 5 to 25)
            if ($numericSize >= 5 && $numericSize <= 25) {
                return 1.0 + (($numericSize - 12.0) * 0.015);
            }
        }

        return 1.000;
    }

    // Helper attribute: effective price
    public function getEffectivePriceAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        $purities = $this->gold_purities;

        // If dynamic pricing parameters exist, calculate benchmark price for first purity and first size variant
        if ($this->base_gold_weight > 0 && ($attrs['pricing_mode'] ?? '') === 'dynamic' && !empty($purities)) {
            $firstPurity = $purities[0];
            $firstSize = null;
            $firstWeight = null;

            if (!empty($attrs['size_variants']) && is_array($attrs['size_variants'])) {
                foreach ($attrs['size_variants'] as $sv) {
                    if (isset($sv['size']) && $sv['size'] !== '') {
                        $firstSize = $sv['size'];
                        if (isset($sv['weight_grams']) && (float) $sv['weight_grams'] > 0) {
                            $firstWeight = (float) $sv['weight_grams'];
                        }
                        break;
                    }
                }
            }

            $diamondCarat = $this->diamond_carat_weight;
            $sideCarat = $this->resolveSideDiamondCaratForCenter($diamondCarat > 0 ? $diamondCarat : null);
            $sideFixed = $this->side_diamond_fixed_value;
            $clarities = $this->diamond_clarities;
            $firstClarity = !empty($clarities) ? $clarities[0] : 'VVS1';

            $calc = \App\Services\BullionPricingService::calculateFinalPrice(
                $this->base_gold_weight,
                $this->making_charge_per_gram,
                $this->diamond_stone_value,
                $firstPurity,
                $firstSize ?: 'Size 12',
                null,
                null,
                $this->profit_margin_percent,
                $diamondCarat > 0 ? $diamondCarat : null,
                $firstClarity,
                $sideCarat > 0 ? $sideCarat : null,
                $sideFixed > 0 ? $sideFixed : null
            );
            return (float) $calc['final_price'];
        }

        // Check manual size variants if available
        if (!empty($attrs['size_variants']) && is_array($attrs['size_variants'])) {
            $firstPurity = !empty($purities) ? $purities[0] : '';
            $pLower = strtolower($firstPurity);
            $firstVariant = reset($attrs['size_variants']);
            if ($firstVariant) {
                if ((str_contains($pLower, 'silver') || str_contains($pLower, '925')) && !empty($firstVariant['price_silver']) && (float) $firstVariant['price_silver'] > 0) {
                    return (float) $firstVariant['price_silver'];
                }
                if (str_contains($pLower, '22') && !empty($firstVariant['price_22k']) && (float) $firstVariant['price_22k'] > 0) {
                    return (float) $firstVariant['price_22k'];
                }
                if (str_contains($pLower, '18') && !empty($firstVariant['price_18k']) && (float) $firstVariant['price_18k'] > 0) {
                    return (float) $firstVariant['price_18k'];
                }
                if (str_contains($pLower, '14') && !empty($firstVariant['price_14k']) && (float) $firstVariant['price_14k'] > 0) {
                    return (float) $firstVariant['price_14k'];
                }
                if (str_contains($pLower, '10') && !empty($firstVariant['price_10k']) && (float) $firstVariant['price_10k'] > 0) {
                    return (float) $firstVariant['price_10k'];
                }
                if (!empty($firstVariant['price']) && (float) $firstVariant['price'] > 0) {
                    return (float) $firstVariant['price'];
                }
            }
        }

        if (!empty($purities) && !empty($attrs['purity_prices'])) {
            $firstPurity = $purities[0];
            if (isset($attrs['purity_prices'][$firstPurity]) && is_numeric($attrs['purity_prices'][$firstPurity])) {
                $val = (float) $attrs['purity_prices'][$firstPurity];
                if ($val > 0) {
                    return $val;
                }
            }
        }

        return (float) ($this->sale_price && $this->sale_price < $this->price ? $this->sale_price : $this->price);
    }

    // Helper attribute: effective MRP (Strikethrough / Line-wala price)
    public function getEffectiveMrpAttribute(): ?float
    {
        $attrs = $this->jewellery_attributes;
        $cutPercent = max(0.0, (float) ($attrs['cut_price_percent'] ?? 0));
        if ($cutPercent > 0) {
            return (float) round($this->effective_price * (1 + ($cutPercent / 100)));
        }

        if (!empty($attrs['common_cut_price']) && (float) $attrs['common_cut_price'] > 0) {
            return (float) $attrs['common_cut_price'];
        }

        $purities = $this->gold_purities;

        // Dynamic gold pricing: calculate benchmark MRP for primary purity and first size variant
        if ($this->base_gold_weight > 0 && ($attrs['pricing_mode'] ?? '') === 'dynamic' && !empty($purities)) {
            $firstPurity = $purities[0];
            $firstSize = null;
            $firstWeight = null;

            if (!empty($attrs['size_variants']) && is_array($attrs['size_variants'])) {
                foreach ($attrs['size_variants'] as $sv) {
                    if (isset($sv['size']) && $sv['size'] !== '') {
                        $firstSize = $sv['size'];
                        if (isset($sv['weight_grams']) && (float) $sv['weight_grams'] > 0) {
                            $firstWeight = (float) $sv['weight_grams'];
                        }
                        break;
                    }
                }
            }

            $diamondCarat = $this->diamond_carat_weight;
            $sideCarat = $this->resolveSideDiamondCaratForCenter($diamondCarat > 0 ? $diamondCarat : null);
            $sideFixed = $this->side_diamond_fixed_value;
            $clarities = $this->diamond_clarities;
            $firstClarity = !empty($clarities) ? $clarities[0] : 'VVS1';

            $calc = \App\Services\BullionPricingService::calculateFinalPrice(
                $this->base_gold_weight,
                $this->making_charge_per_gram,
                $this->diamond_stone_value,
                $firstPurity,
                $firstSize ?: 'Size 12',
                null,
                null,
                $this->profit_margin_percent,
                $diamondCarat > 0 ? $diamondCarat : null,
                $firstClarity,
                $sideCarat > 0 ? $sideCarat : null,
                $sideFixed > 0 ? $sideFixed : null
            );
            return (float) $calc['mrp_price'];
        }

        // Check manual size variants MRP
        if (!empty($attrs['size_variants']) && is_array($attrs['size_variants'])) {
            $firstPurity = !empty($purities) ? $purities[0] : '';
            $pLower = strtolower($firstPurity);
            $firstVariant = reset($attrs['size_variants']);
            if ($firstVariant) {
                if ((str_contains($pLower, 'silver') || str_contains($pLower, '925')) && !empty($firstVariant['mrp_silver']) && (float) $firstVariant['mrp_silver'] > 0) {
                    return (float) $firstVariant['mrp_silver'];
                }
                if (str_contains($pLower, '22') && !empty($firstVariant['mrp_22k']) && (float) $firstVariant['mrp_22k'] > 0) {
                    return (float) $firstVariant['mrp_22k'];
                }
                if (str_contains($pLower, '18') && !empty($firstVariant['mrp_18k']) && (float) $firstVariant['mrp_18k'] > 0) {
                    return (float) $firstVariant['mrp_18k'];
                }
                if (str_contains($pLower, '14') && !empty($firstVariant['mrp_14k']) && (float) $firstVariant['mrp_14k'] > 0) {
                    return (float) $firstVariant['mrp_14k'];
                }
                if (str_contains($pLower, '10') && !empty($firstVariant['mrp_10k']) && (float) $firstVariant['mrp_10k'] > 0) {
                    return (float) $firstVariant['mrp_10k'];
                }
                if (!empty($firstVariant['mrp']) && (float) $firstVariant['mrp'] > 0) {
                    return (float) $firstVariant['mrp'];
                }
            }
        }

        if (!empty($purities) && !empty($attrs['purity_mrp'])) {
            $firstPurity = $purities[0];
            if (isset($attrs['purity_mrp'][$firstPurity]) && is_numeric($attrs['purity_mrp'][$firstPurity])) {
                $val = (float) $attrs['purity_mrp'][$firstPurity];
                if ($val > 0) {
                    return $val;
                }
            }
        }

        return ($this->price && (float) $this->price > (float) $this->effective_price)
            ? (float) $this->price
            : null;
    }

    /**
     * Authoritative price resolution for a specific set of customer-selected options.
     */
    public function calculatePriceForOptions(array $options = []): float
    {
        return \App\Services\BullionPricingService::resolveItemPrice($this, $options);
    }

    /**
     * Authoritative MRP resolution for a specific set of customer-selected options.
     */
    public function calculateMrpForOptions(array $options = []): float
    {
        return \App\Services\BullionPricingService::resolveItemMrp($this, $options);
    }


    public function getJewelleryAttributesAttribute(): array
    {
        $raw = $this->getAttribute('attributes');
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw)) {
            return json_decode($raw, true) ?: [];
        }
        return [];
    }

    public function getGoldPuritiesAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        if (array_key_exists('gold_purities', $attrs)) {
            $purities = is_array($attrs['gold_purities']) ? array_values(array_filter($attrs['gold_purities'])) : [];
            $canonicalOrder = ['10KT Gold', '14KT Gold', '18KT Gold', '22KT Gold', '925 Silver'];
            usort($purities, function ($a, $b) use ($canonicalOrder) {
                $posA = array_search($a, $canonicalOrder);
                $posB = array_search($b, $canonicalOrder);
                $idxA = $posA !== false ? $posA : 999;
                $idxB = $posB !== false ? $posB : 999;
                return $idxA <=> $idxB;
            });
            return $purities;
        }
        return ['14KT Gold', '18KT Gold', '22KT Gold'];
    }

    public function getMetalColorsAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        if (array_key_exists('metal_colors', $attrs)) {
            $colors = is_array($attrs['metal_colors']) ? array_values(array_filter($attrs['metal_colors'])) : [];
            $canonicalOrder = ['Yellow Gold', 'White Gold', 'Rose Gold'];
            usort($colors, function ($a, $b) use ($canonicalOrder) {
                $posA = array_search($a, $canonicalOrder);
                $posB = array_search($b, $canonicalOrder);
                $idxA = $posA !== false ? $posA : 999;
                $idxB = $posB !== false ? $posB : 999;
                return $idxA <=> $idxB;
            });
            return $colors;
        }
        return ['Yellow Gold', 'White Gold', 'Rose Gold'];
    }

    public function getColorGalleriesAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        $colorData = !empty($attrs['color_images']) ? (array) $attrs['color_images'] : [];

        // In Filament Admin Panel, return raw storage paths
        if (request()->is('admin*') || request()->routeIs('filament.*')) {
            $galleries = [];
            foreach ($colorData as $color => $val) {
                $galleries[$color] = is_array($val) ? array_values(array_filter($val)) : (empty($val) ? [] : [$val]);
            }
            return $galleries;
        }

        // On frontend, resolve each photo to full public URLs
        $resolved = [];
        foreach ($colorData as $color => $val) {
            $list = is_array($val) ? array_values(array_filter($val)) : (empty($val) ? [] : [$val]);
            $resolved[$color] = array_values(array_filter(array_map(function ($imgPath) {
                if (empty($imgPath) || !is_string($imgPath)) return null;
                if (str_starts_with($imgPath, 'http://') || str_starts_with($imgPath, 'https://') || str_starts_with($imgPath, '/')) {
                    $url = $imgPath;
                } else {
                    $url = asset('storage/' . $imgPath);
                }
                $path = parse_url($url, PHP_URL_PATH);
                if ($path && str_starts_with($path, '/storage/')) {
                    $relPath = substr($path, strlen('/storage/'));
                    $webpRelPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $relPath);
                    if (file_exists(storage_path('app/public/' . $webpRelPath))) {
                        $url = asset('storage/' . $webpRelPath);
                    }
                }
                return $url;
            }, $list)));
        }
        return $resolved;
    }

    public function getColorImagesAttribute(): array
    {
        $galleries = $this->color_galleries;
        $primary = [];
        foreach ($galleries as $color => $list) {
            if (!empty($list) && is_array($list)) {
                $primary[$color] = $list[0];
            }
        }
        return $primary;
    }

    /**
     * Normalize shorthand or slug metal tone names (e.g. "white", "rose-gold") to canonical labels.
     */
    public static function normalizeMetalColor(?string $rawColor): ?string
    {
        if ($rawColor === null) {
            return null;
        }

        $trimmed = trim($rawColor);
        if ($trimmed === '') {
            return null;
        }

        $key = strtolower(str_replace(['_', '-'], ' ', preg_replace('/\s+/', ' ', $trimmed)));

        return match ($key) {
            'yellow', 'yellow gold' => 'Yellow Gold',
            'white', 'white gold' => 'White Gold',
            'rose', 'rose gold' => 'Rose Gold',
            default => $trimmed,
        };
    }

    /**
     * Resolve which metal color should be selected by default for this product,
     * prioritizing an active filter/requested color when supported by the product.
     */
    public function resolveSelectedColor(?string $requestedColor = null): string
    {
        $cardColors = $this->metal_colors ?? [];
        $cardColorImages = $this->color_images ?: [];
        $fallback = !empty($cardColors) ? $cardColors[0] : 'Yellow Gold';

        $normalizedRequest = self::normalizeMetalColor($requestedColor);
        if (!$normalizedRequest) {
            return $fallback;
        }

        foreach ($cardColors as $color) {
            $normalizedCandidate = self::normalizeMetalColor((string) $color);
            if (strcasecmp((string) $color, $normalizedRequest) === 0
                || ($normalizedCandidate && strcasecmp($normalizedCandidate, $normalizedRequest) === 0)) {
                return (string) $color;
            }
        }

        foreach (array_keys($cardColorImages) as $colorKey) {
            $normalizedKey = self::normalizeMetalColor((string) $colorKey);
            if (strcasecmp((string) $colorKey, $normalizedRequest) === 0
                || ($normalizedKey && strcasecmp($normalizedKey, $normalizedRequest) === 0)) {
                return (string) $colorKey;
            }
        }

        return $fallback;
    }

    /**
     * Resolve the thumbnail image URL for a given metal color with fallback to primary image.
     */
    public function imageForColor(?string $color): ?string
    {
        $cardColorImages = $this->color_images ?: [];
        $normalizedTarget = self::normalizeMetalColor($color);

        if ($normalizedTarget && !empty($cardColorImages)) {
            if (!empty($cardColorImages[$normalizedTarget])) {
                return $cardColorImages[$normalizedTarget];
            }

            foreach ($cardColorImages as $key => $url) {
                $normalizedKey = self::normalizeMetalColor((string) $key);
                if ($url && (strcasecmp((string) $key, $normalizedTarget) === 0
                    || ($normalizedKey && strcasecmp($normalizedKey, $normalizedTarget) === 0))) {
                    return $url;
                }
            }
        }

        return $this->primary_image_url ?: ($this->images[0] ?? null);
    }

    public function getSizeLabelAttribute(): string
    {
        $attrs = $this->jewellery_attributes;
        return !empty($attrs['size_label']) ? $attrs['size_label'] : 'Size';
    }

    public function getDiamondCaratAttribute(): ?string
    {
        return $this->jewellery_attributes['diamond_carat'] ?? null;
    }

    public function getDiamondCaratWeightAttribute(): float
    {
        $attrs = $this->jewellery_attributes;
        if (isset($attrs['diamond_carat_weight']) && is_numeric($attrs['diamond_carat_weight'])) {
            return (float) $attrs['diamond_carat_weight'];
        }
        if (!empty($attrs['diamond_carat'])) {
            if (is_numeric($attrs['diamond_carat'])) {
                return (float) $attrs['diamond_carat'];
            }
            if (preg_match('/([\d\.]+)/', (string) $attrs['diamond_carat'], $m)) {
                return (float) $m[1];
            }
        }
        if (!empty($attrs['diamond_carat_options']) && is_array($attrs['diamond_carat_options'])) {
            $first = reset($attrs['diamond_carat_options']);
            if (preg_match('/([\d\.]+)/', (string) $first, $m)) {
                return (float) $m[1];
            }
        }
        return 0.0;
    }

    public function getDiamondCaratOptionsAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        if (!empty($attrs['diamond_carat_options']) && is_array($attrs['diamond_carat_options'])) {
            return array_values(array_filter($attrs['diamond_carat_options']));
        }
        if ($this->diamond_carat_weight > 0) {
            $wt = $this->diamond_carat_weight;
            return [(rtrim(rtrim(number_format($wt, 2, '.', ''), '0'), '.') ?: '0') . ' ct'];
        }
        return [];
    }

    public function getDiamondClaritiesAttribute(): array
    {
        $attrs = $this->jewellery_attributes;
        if (!empty($attrs['diamond_clarities']) && is_array($attrs['diamond_clarities'])) {
            return array_values(array_filter($attrs['diamond_clarities']));
        }
        if ($this->diamond_carat_weight > 0 || $this->side_diamond_carat_weight > 0 || !empty($this->normalized_center_side_weights)) {
            return \App\Services\BullionPricingService::DIAMOND_CLARITIES;
        }
        return [];
    }

    /**
     * Safe fallback accessor for custom/dynamic jewellery attributes.
     */
    public function getCustomAttribute(string $key, mixed $default = null): mixed
    {
        $attrs = $this->jewellery_attributes;
        if (isset($attrs[$key])) {
            return $attrs[$key];
        }
        if (isset($this->attributes[$key])) {
            return $this->attributes[$key];
        }
        return $this->{$key} ?? $default;
    }

    public function getDiamondColorClarityAttribute(): ?string
    {
        return $this->jewellery_attributes['diamond_color']
            ?? $this->jewellery_attributes['diamond_color_clarity']
            ?? null;
    }

    public function getDiamondColorAttribute(): ?string
    {
        return $this->jewellery_attributes['diamond_color']
            ?? $this->jewellery_attributes['diamond_color_clarity']
            ?? null;
    }

    public function getDiamondCutAttribute(): ?string
    {
        return $this->jewellery_attributes['diamond_cut'] ?? null;
    }

    public function getCertificationAttribute(): string
    {
        return $this->jewellery_attributes['certification'] ?? '100% Certified Natural Diamonds';
    }

    protected static function booted()
    {
        static::saving(function ($product) {
            // Auto-convert READY_TO_SHIP to MADE_TO_ORDER when stock reaches 0 or below
            if ($product->inventory_type === 'READY_TO_SHIP' && $product->stock <= 0) {
                $product->inventory_type = 'MADE_TO_ORDER';
            }
        });
    }

    // Helper check: availability
    public function getIsAvailableAttribute(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        // Both READY_TO_SHIP and MADE_TO_ORDER are available (READY_TO_SHIP auto-converts to MADE_TO_ORDER when stock is 0)
        return true;
    }

    // Scope for published products
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Relationship: A product belongs to many collections (Pivot: collection_product).
     */
    public function collections(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_product')
                    ->withTimestamps();
    }

    /**
     * Determine if the product has a video attached (uploaded or URL).
     */
    public function getHasVideoAttribute(): bool
    {
        return !empty($this->video_path) || !empty($this->video_url);
    }

    /**
     * Resolve the playable video URL (local storage asset takes precedence over external link).
     */
    public function getVideoAssetUrlAttribute(): ?string
    {
        if (!empty($this->video_path)) {
            return asset('storage/' . $this->video_path);
        }

        if (!empty($this->video_url)) {
            return $this->video_url;
        }

        return null;
    }

    /**
     * Extract YouTube Video ID from any standard YouTube URL (watch, shorts, embed, youtu.be).
     */
    public function getYoutubeIdAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        $pattern = '/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:embed\/|v\/|shorts\/|watch\?(?:.*&)?v=))([\w-]{11})/i';
        if (preg_match($pattern, trim($this->video_url), $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Return standard YouTube embed URL with optimal parameters.
     */
    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        $ytId = $this->youtube_id;
        if ($ytId) {
            return "https://www.youtube.com/embed/{$ytId}?rel=0&playsinline=1&enablejsapi=1";
        }
        return null;
    }

    /**
     * Extract Vimeo Video ID if applicable.
     */
    public function getVimeoIdAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        if (preg_match('/(?:vimeo\.com\/(?:video\/)?|player\.vimeo\.com\/video\/)(\d+)/i', trim($this->video_url), $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Return Vimeo embed URL if applicable.
     */
    public function getVimeoEmbedUrlAttribute(): ?string
    {
        $vimeoId = $this->vimeo_id;
        if ($vimeoId) {
            return "https://player.vimeo.com/video/{$vimeoId}?dnt=1&playsinline=1";
        }
        return null;
    }

    /**
     * Resolve thumbnail / poster for the video automatically.
     * YouTube and Vimeo thumbnails are resolved from their APIs.
     * For uploaded videos without custom thumbnail, returns null so the player renders the native video frame.
     */
    public function getVideoThumbnailUrlAttribute(): ?string
    {
        if (!empty($this->video_thumbnail)) {
            return asset('storage/' . $this->video_thumbnail);
        }

        if ($this->youtube_id) {
            return "https://img.youtube.com/vi/{$this->youtube_id}/hqdefault.jpg";
        }

        if ($this->vimeo_id) {
            return "https://vumbnail.com/{$this->vimeo_id}.jpg";
        }

        return null;
    }
}
