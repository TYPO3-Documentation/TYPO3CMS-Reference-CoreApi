<?php

namespace MyVendor\MyExtension;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;

final class MyClass
{
  public function __construct(
    #[Autowire(service: 'cache.myext_mycache')]
    private readonly FrontendInterface $cache,
  ) {}

  //...
}
