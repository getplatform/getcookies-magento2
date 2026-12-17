<?php
/**
 * GetCookie Auto-Updated Cookie Declaration Block
 *
 * Usage in any Magento CMS page (e.g. Privacy & Cookie Policy):
 * {{block class="GetCookie\CookieConsent\Block\Declaration" layout="accordion"}}
 *
 * @copyright 2026 Getia AS
 * @license   MIT
 */
namespace GetCookie\CookieConsent\Block;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Declaration extends Widget
{
    /**
     * @var string
     */
    protected $_template = 'GetCookie_CookieConsent::declaration.phtml';

    /**
     * @var ResolverInterface
     */
    private $localeResolver;

    public function __construct(
        Context $context,
        ScopeConfigInterface $scopeConfig,
        ResolverInterface $localeResolver,
        array $data = []
    ) {
        parent::__construct($context, $scopeConfig, $data);
        $this->localeResolver = $localeResolver;
    }

    /**
     * Two-letter language code for the current Magento store view.
     *
     * @return string
     */
    public function getLanguageCode(): string
    {
        $explicit = trim((string) $this->getData('language'));
        if ($explicit !== '') {
            return strtolower(substr($explicit, 0, 2));
        }
        $locale = (string) $this->localeResolver->getLocale();
        $code = strtolower(substr($locale, 0, 2));

        return ($code === 'nb' || $code === 'nn') ? 'no' : ($code ?: 'en');
    }

    /**
     * Optional layout override (`accordion`, `table`, `cards`, `flat`).
     *
     * @return string
     */
    public function getLayoutStyle(): string
    {
        $layout = strtolower(trim((string) $this->getData('layout')));

        return in_array($layout, ['accordion', 'table', 'cards', 'flat'], true) ? $layout : '';
    }
}
