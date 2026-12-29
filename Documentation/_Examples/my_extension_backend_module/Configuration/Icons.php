<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

return [
  'my-extension-backend-module-conferences' => [
    'provider' => SvgIconProvider::class,
    'source' => 'EXT:my_extension_backend_module/Resources/Public/Icons/Conferences.svg',
  ],
  'my-extension-backend-module-moderation' => [
    'provider' => SvgIconProvider::class,
    'source' => 'EXT:my_extension_backend_module/Resources/Public/Icons/Moderation.svg',
  ],
];
