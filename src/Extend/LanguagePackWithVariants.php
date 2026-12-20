<?php

/*
 * This file is part of flarum-lang/utils.
 *
 * Copyright (c) 2023 Robert Korulczyk <robert@korulczyk.pl>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace FlarumLang\Utils\Extend;

use Flarum\Extend\Event;
use Flarum\Extend\ExtenderInterface;
use Flarum\Extend\LanguagePack;
use Flarum\Extend\LifecycleInterface;
use Flarum\Extension\Extension;
use Flarum\Frontend\Assets;
use Flarum\Frontend\Compiler\Source\SourceCollector;
use Flarum\Settings\Event\Saved;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use function file_get_contents;
use function json_encode;

/**
 * Class LanguagePackWithVariants.
 *
 * @author Robert Korulczyk <robert@korulczyk.pl>
 */
class LanguagePackWithVariants implements ExtenderInterface, LifecycleInterface {

	private $path;
	private $variants;
	private $defaultVariant;
	private $label;
	private $code;
	private $title;
	private $direction;

	public function __construct(array $config, string $path = '/locale') {
		$this->path = $path;
		if (empty($config['variants']) || !is_array($config['variants']) || count($config['variants']) < 2) {
			throw new InvalidArgumentException('Invalid variants config.');
		}
		$this->variants = $config['variants'];
		$this->defaultVariant = $config['defaultVariant'] ?? reset($config['variants']);
		$this->label = $config['label'] ?? 'Variant';
	}

	/**
	 * The locale code, such as "en" or "pt-BR".
	 */
	public function code(string $code): self {
		$this->code = $code;

		return $this;
	}

	/**
	 * The language's name, written in that language.
	 */
	public function title(string $title): self {
		$this->title = $title;

		return $this;
	}

	/**
	 * The direction the language is written in: "ltr" or "rtl". Defaults to "ltr" when not set.
	 */
	public function direction(string $direction): self {
		$this->direction = $direction;

		return $this;
	}

	public function extend(Container $container, ?Extension $extension = null): void {
		if ($extension === null) {
			throw new InvalidArgumentException('I need an extension instance to register a language pack.');
		}

		/* @var $settings SettingsRepositoryInterface */
		$settings = resolve('flarum.settings');
		$configKey = $extension->getId() . '.variant';
		$variant = $settings->get($configKey, $this->defaultVariant);

		$this->registerAssets($container, $extension, [
			'setting' => $configKey,
			'type' => 'select',
			'label' => $this->label,
			'options' => $this->variants,
			'default' => $this->defaultVariant,
		]);
		$this->createLanguagePack("{$this->path}/$variant")->extend($container, $extension);
		$locale = $this->code ?? $extension->composerJsonAttribute('extra.flarum-locale.code');
		(new Event())
			->listen(Saved::class, function (Saved $event) use ($container, $configKey, $locale) {
				foreach ($event->settings as $setting => $value) {
					if ($setting === $configKey) {
						$container->make('flarum.locales')->clearCache();
						$container->make('flarum.assets.forum')->makeLocaleJs($locale)->flush();
						$container->make('flarum.assets.admin')->makeLocaleJs($locale)->flush();
					}
				}
			})
			->extend($container, $extension);
	}

	private function createLanguagePack(string $path): LanguagePack {
		$pack = new LanguagePack($path);
		if ($this->code !== null) {
			$pack->code($this->code);
		}
		if ($this->title !== null) {
			$pack->title($this->title);
		}
		if ($this->direction !== null) {
			$pack->direction($this->direction);
		}

		return $pack;
	}

	public function onEnable(Container $container, Extension $extension): void {
		$container->make('flarum.locales')->clearCache();
	}

	public function onDisable(Container $container, Extension $extension): void {
		$container->make('flarum.locales')->clearCache();
	}

	private function registerAssets(Container $container, Extension $extension, array $settings): void {
		$abstract = 'flarum.assets.admin';

		$container->resolving($abstract, function (Assets $assets) use ($extension, $settings) {
			$assets->js(function (SourceCollector $sources) use ($extension, $settings) {
				$sources->addString(function () use ($extension, $settings) {
					$js = file_get_contents(__DIR__ . '/../../js/dist/languagePackWithVariants.js');
					$js = strtr($js, [
						'PLACEHOLDER_INITIALIZER_ID' => json_encode($extension->getId() . '-languagePackWithVariants'),
						'PLACEHOLDER_EXTENSION_ID' => json_encode($extension->getId()),
						'PLACEHOLDER_SETTINGS' => json_encode($settings),
					]);
					return <<<JS
						var module={};
						$js
						flarum.extensions['{$extension->getId()}-languagePackWithVariants']=module.exports;
						JS;
				});
			});
		});
	}
}
