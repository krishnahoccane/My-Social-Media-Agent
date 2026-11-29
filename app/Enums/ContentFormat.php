<?php

namespace App\Enums;

enum ContentFormat: string
{
    case SingleImage = 'single_image';
    case Carousel = 'carousel';
    case ShortVideo = 'short_video';
    case Reel = 'reel';
    case Story = 'story';
    case TextPost = 'text_post';
    case LongFormPost = 'long_form_post';
    case Infographic = 'infographic';
    case Poll = 'poll';
    case LinkPost = 'link_post';
    case Video = 'video';
    case Other = 'other';

    public function label(): string
    {
        return str_replace('_', ' ', $this->value);
    }

    /**
     * @return list<string>
     */
    public static function supportedForPlatform(string $platform): array
    {
        return match ($platform) {
            'instagram' => ['single_image', 'carousel', 'reel', 'story', 'short_video'],
            'facebook' => ['single_image', 'carousel', 'video', 'short_video', 'text_post', 'link_post', 'poll'],
            'linkedin' => ['single_image', 'carousel', 'video', 'text_post', 'long_form_post', 'infographic', 'link_post', 'poll'],
            'youtube' => ['video', 'short_video'],
            'threads' => ['text_post', 'single_image', 'carousel', 'short_video', 'poll'],
            'x' => ['text_post', 'single_image', 'video', 'short_video', 'link_post', 'poll'],
            'pinterest' => ['single_image', 'video', 'infographic', 'link_post'],
            default => array_column(self::cases(), 'value'),
        };
    }
}
