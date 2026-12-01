<?php

namespace App\Services\QR;

use App\Models\QRTemplate;
use Illuminate\Database\Eloquent\Collection;

class QRTemplateManager
{
    /**
     * Curated professional design presets.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getPresets(): array
    {
        return [
            'modern_slate' => [
                'name' => 'Modern Slate',
                'description' => 'Clean corporate aesthetic with maximum contrast',
                'badge' => 'Default',
                'foreground_color' => '#1e293b',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'square',
                'eye_shape' => 'square',
                'eye_color' => '#1e293b',
                'frame_type' => 'none',
                'frame_text' => 'SCAN ME',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#1e293b',
                'error_correction' => 'M',
                'margin' => 2,
            ],
            'royal_indigo' => [
                'name' => 'Royal Indigo',
                'description' => 'Vibrant indigo with rounded modules and Call-To-Action frame',
                'badge' => 'Popular',
                'foreground_color' => '#4338ca',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'rounded',
                'eye_shape' => 'circle',
                'eye_color' => '#4338ca',
                'frame_type' => 'scan_me',
                'frame_text' => 'SCAN ME',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#4338ca',
                'error_correction' => 'M',
                'margin' => 2,
            ],
            'emerald_business' => [
                'name' => 'Emerald Business',
                'description' => 'Organic dot modules with deep emerald tones',
                'badge' => 'Business',
                'foreground_color' => '#065f46',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'dots',
                'eye_shape' => 'circle',
                'eye_color' => '#065f46',
                'frame_type' => 'scan_me',
                'frame_text' => 'CONNECT',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#065f46',
                'error_correction' => 'M',
                'margin' => 2,
            ],
            'ruby_social' => [
                'name' => 'Ruby Social',
                'description' => 'High-energy crimson design ideal for Instagram and TikTok links',
                'badge' => 'Social',
                'foreground_color' => '#be123c',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'rounded',
                'eye_shape' => 'rounded',
                'eye_color' => '#be123c',
                'frame_type' => 'scan_me',
                'frame_text' => 'FOLLOW US',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#be123c',
                'error_correction' => 'M',
                'margin' => 2,
            ],
            'monochrome_minimal' => [
                'name' => 'Monochrome Minimal',
                'description' => 'Absolute black on crisp white with dot modules',
                'badge' => 'Minimal',
                'foreground_color' => '#000000',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'dots',
                'eye_shape' => 'square',
                'eye_color' => '#000000',
                'frame_type' => 'none',
                'frame_text' => 'SCAN ME',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#000000',
                'error_correction' => 'M',
                'margin' => 3,
            ],
            'violet_card' => [
                'name' => 'Violet Card',
                'description' => 'Full framed card presentation with elegant purple header',
                'badge' => 'Showcase',
                'foreground_color' => '#6d28d9',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'rounded',
                'eye_shape' => 'circle',
                'eye_color' => '#6d28d9',
                'frame_type' => 'card',
                'frame_text' => 'SCAN TO EXPLORE',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#6d28d9',
                'error_correction' => 'Q',
                'margin' => 2,
            ],
            'luxury_diamond' => [
                'name' => 'Luxury Diamond',
                'description' => 'Deep navy diamonds paired with matching diamond corner eyes',
                'badge' => 'Premium',
                'foreground_color' => '#0f172a',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'diamond',
                'eye_shape' => 'diamond',
                'eye_color' => '#b45309',
                'frame_type' => 'scan_me',
                'frame_text' => 'VIP ACCESS',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#0f172a',
                'error_correction' => 'Q',
                'margin' => 2,
            ],
            'petal_leaf' => [
                'name' => 'Botanical Leaf',
                'description' => 'Classy diagonal leaf pattern with matching petal finder eyes',
                'badge' => 'Stylish',
                'foreground_color' => '#047857',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'classy',
                'eye_shape' => 'leaf',
                'eye_color' => '#064e3b',
                'frame_type' => 'scan_me',
                'frame_text' => 'SCAN MENU',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#047857',
                'error_correction' => 'M',
                'margin' => 2,
            ],
            'ocean_bars' => [
                'name' => 'Ocean Stripes',
                'description' => 'Sleek horizontal capsule bars with squircle corner frames',
                'badge' => 'Modern',
                'foreground_color' => '#0369a1',
                'background_color' => '#ffffff',
                'transparent_bg' => false,
                'module_shape' => 'bars-h',
                'eye_shape' => 'soft-rounded',
                'eye_color' => '#0284c7',
                'frame_type' => 'top_banner',
                'frame_text' => 'SCAN NOW',
                'frame_color' => '#ffffff',
                'frame_bg_color' => '#0369a1',
                'error_correction' => 'M',
                'margin' => 2,
            ],
        ];
    }

    /**
     * Retrieve all saved custom user templates.
     */
    public function getUserTemplates(): Collection
    {
        return QRTemplate::orderByDesc('is_favorite')
            ->orderBy('name')
            ->get();
    }

    /**
     * Save a custom design configuration as a new reusable template.
     *
     * @param  array<string, mixed>  $designConfig
     */
    public function saveTemplate(string $name, array $designConfig, ?string $description = null): QRTemplate
    {
        return QRTemplate::create([
            'name' => trim($name),
            'description' => $description ? trim($description) : null,
            'design_config' => $designConfig,
            'is_favorite' => false,
        ]);
    }

    /**
     * Find a user template by ID.
     */
    public function findTemplate(int $id): ?QRTemplate
    {
        return QRTemplate::find($id);
    }

    /**
     * Delete a saved user template.
     */
    public function deleteTemplate(int $id): bool
    {
        $template = $this->findTemplate($id);
        if (! $template) {
            return false;
        }

        return (bool) $template->delete();
    }

    /**
     * Toggle favorite status on a template.
     */
    public function toggleFavorite(int $id): ?QRTemplate
    {
        $template = $this->findTemplate($id);
        if (! $template) {
            return null;
        }

        $template->update(['is_favorite' => ! $template->is_favorite]);

        return $template->fresh();
    }
}
