<?php
/**
 * GetCookie Widget Block
 *
 * @copyright 2026 Getia AS
 * @license   MIT
 */
namespace GetCookie\CookieConsent\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Widget extends Template
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param Context $context
     * @param ScopeConfigInterface $scopeConfig
     * @param array $data
     */
    public function __construct(
        Context $context,
        ScopeConfigInterface $scopeConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Check if module is enabled
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->scopeConfig->isSetFlag(
            'getcookie_settings/general/enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Check if Free Standalone Mode is enabled when no Domain ID is set
     *
     * @return bool
     */
    public function isStandaloneEnabled()
    {
        $value = $this->scopeConfig->getValue(
            'getcookie_settings/general/standalone_free_mode',
            ScopeInterface::SCOPE_STORE
        );

        return $value === null ? true : (bool) $value;
    }

    /**
     * Check whether `?getcookies_preview=1` is requested
     *
     * @return bool
     */
    public function isPreviewMode()
    {
        return (string) $this->getRequest()->getParam('getcookies_preview') === '1';
    }

    /**
     * Get Domain ID (automatically extracts 36-char UUID if a full snippet or URL was pasted).
     *
     * @return string|null
     */
    public function getDomainId()
    {
        $raw = (string) $this->scopeConfig->getValue(
            'getcookie_settings/general/domain_id',
            ScopeInterface::SCOPE_STORE
        );
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $raw, $matches)) {
            return strtolower($matches[0]);
        }

        return $raw;
    }

    /**
     * Get local standalone banner script URL
     *
     * @return string
     */
    public function getStandaloneBannerUrl()
    {
        return $this->getViewFileUrl('GetCookie_CookieConsent::js/standalone-banner.min.js');
    }

    /**
     * Render the synchronous standalone banner script tag
     *
     * @return string
     */
    public function renderStandaloneScriptTag()
    {
        $previewAttr = $this->isPreviewMode() ? ' data-preview="true"' : '';
        return '<script src="'
            . $this->escapeHtmlAttr($this->getStandaloneBannerUrl())
            . '" data-platform="magento" data-show-branding="true" data-cfasync="false" data-no-optimize="1" data-no-defer="1"'
            . $previewAttr
            . '></script>';
    }

    /**
     * Get API Key
     *
     * @return string|null
     */
    public function getApiKey()
    {
        return $this->scopeConfig->getValue(
            'getcookie_settings/general/api_key',
            ScopeInterface::SCOPE_STORE
        );
    }
}
