<?php
/**
 * GetCookie Paid Mode Studio, 1-Click Design Match & Dynamic Cookie Page Admin Block
 *
 * @copyright 2026 Getia AS
 * @license   MIT
 */
namespace GetCookie\CookieConsent\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class PaidModeStudio extends Field
{
    /**
     * @var string
     */
    protected $_template = 'GetCookie_CookieConsent::system/config/paid_mode_studio.phtml';

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var EncryptorInterface
     */
    protected $encryptor;

    /**
     * @param Context $context
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param EncryptorInterface $encryptor
     * @param array $data
     */
    public function __construct(
        Context $context,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        EncryptorInterface $encryptor,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->encryptor = $encryptor;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element)
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();
        return parent::render($element);
    }

    /**
     * @inheritDoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        return $this->_toHtml();
    }

    /**
     * Current website/store scope code & ID for reading scoped config if selected in admin.
     *
     * @return array{0: string, 1: int|null}
     */
    private function getCurrentScope(): array
    {
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        if ($storeId > 0) {
            return [ScopeInterface::SCOPE_STORE, $storeId];
        }
        $websiteId = (int) $this->getRequest()->getParam('website', 0);
        if ($websiteId > 0) {
            return [ScopeInterface::SCOPE_WEBSITE, $websiteId];
        }

        return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
    }

    /**
     * Get normalized 36-char Domain UUID or empty string.
     *
     * @return string
     */
    public function getDomainId(): string
    {
        list($scopeType, $scopeCode) = $this->getCurrentScope();
        $raw = trim((string) $this->scopeConfig->getValue('getcookie_settings/general/domain_id', $scopeType, $scopeCode));
        if ($raw === '' && $scopeType !== ScopeConfigInterface::SCOPE_TYPE_DEFAULT) {
            $raw = trim((string) $this->scopeConfig->getValue('getcookie_settings/general/domain_id'));
        }
        if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $raw, $matches)) {
            return strtolower($matches[0]);
        }

        return '';
    }

    /**
     * Decrypt a stored obscure config value safely, handling plain-text tokens gracefully.
     *
     * @param string $path
     * @return string
     */
    private function readDecryptedToken(string $path): string
    {
        list($scopeType, $scopeCode) = $this->getCurrentScope();
        $raw = trim((string) $this->scopeConfig->getValue($path, $scopeType, $scopeCode));
        if ($raw === '' && $scopeType !== ScopeConfigInterface::SCOPE_TYPE_DEFAULT) {
            $raw = trim((string) $this->scopeConfig->getValue($path));
        }
        if ($raw === '') {
            return '';
        }
        if (strpos($raw, 'gcpat_') === 0 || strpos($raw, 'olc_') === 0) {
            return $raw;
        }
        try {
            $decrypted = trim((string) $this->encryptor->decrypt($raw));
            return $decrypted !== '' ? $decrypted : $raw;
        } catch (\Throwable $e) {
            return $raw;
        }
    }

    /**
     * Get Plugin API Token (`gcpat_...`), falling back to `api_key`.
     *
     * @return string
     */
    public function getPluginToken(): string
    {
        $token = $this->readDecryptedToken('getcookie_settings/general/plugin_token');
        if ($token !== '') {
            return $token;
        }

        return $this->readDecryptedToken('getcookie_settings/general/api_key');
    }

    /**
     * Storefront base URL for the active scope.
     *
     * @return string
     */
    public function getStoreBaseUrl(): string
    {
        try {
            $storeId = (int) $this->getRequest()->getParam('store', 0);
            $store = $storeId > 0 ? $this->storeManager->getStore($storeId) : $this->storeManager->getStore();
            return rtrim((string) $store->getBaseUrl(), '/') . '/';
        } catch (\Throwable $e) {
            return '/';
        }
    }

    /**
     * 1-Click Connect URL for Magento.
     *
     * @return string
     */
    public function getConnectUrl(): string
    {
        return 'https://getcookies.co/connect-site?' . http_build_query([
            'platform' => 'magento',
            'site' => $this->getStoreBaseUrl(),
        ]);
    }

    /**
     * CMS page block embed snippet for Dynamic Cookie Declaration.
     *
     * @return string
     */
    public function getDeclarationSnippet(): string
    {
        return '{{block class="GetCookie\\CookieConsent\\Block\\Declaration"}}';
    }
}
