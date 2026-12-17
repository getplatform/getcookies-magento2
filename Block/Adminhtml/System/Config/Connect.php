<?php
/**
 * GetCookie 1-Click Connect & Preview Admin Block
 *
 * @copyright 2026 Getia AS
 * @license   MIT
 */
namespace GetCookie\CookieConsent\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Math\Random;
use Magento\Store\Model\StoreManagerInterface;

class Connect extends Field
{
    /**
     * @var string
     */
    protected $_template = 'GetCookie_CookieConsent::system/config/connect.phtml';

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var WriterInterface
     */
    protected $configWriter;

    /**
     * @var TypeListInterface
     */
    protected $cacheTypeList;

    /**
     * @var Random
     */
    protected $mathRandom;

    /**
     * @var bool
     */
    protected $justConnected = false;

    /**
     * @var string
     */
    protected $connectedDomainId = '';

    /**
     * @var string
     */
    protected $connectedPluginToken = '';

    /**
     * @var EncryptorInterface
     */
    protected $encryptor;

    /**
     * @var ReinitableConfigInterface
     */
    protected $reinitableConfig;

    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param WriterInterface $configWriter
     * @param TypeListInterface $cacheTypeList
     * @param Random $mathRandom
     * @param array $data
     * @param EncryptorInterface|null $encryptor
     * @param ReinitableConfigInterface|null $reinitableConfig
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        WriterInterface $configWriter,
        TypeListInterface $cacheTypeList,
        Random $mathRandom,
        array $data = [],
        ?EncryptorInterface $encryptor = null,
        ?ReinitableConfigInterface $reinitableConfig = null
    ) {
        parent::__construct($context, $data);
        $this->storeManager = $storeManager;
        $this->configWriter = $configWriter;
        $this->cacheTypeList = $cacheTypeList;
        $this->mathRandom = $mathRandom;
        $this->encryptor = $encryptor ?: ObjectManager::getInstance()->get(EncryptorInterface::class);
        $this->reinitableConfig = $reinitableConfig ?: ObjectManager::getInstance()->get(ReinitableConfigInterface::class);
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
        $this->handleConnectCallback();
        return $this->_toHtml();
    }

    /**
     * Process redirect callback from getcookies.co/connect-site if present.
     *
     * @return void
     */
    protected function handleConnectCallback()
    {
        $request = $this->getRequest();
        $rawDomainId = (string) $request->getParam('gc_connected_domain_id', '');
        $state = (string) $request->getParam('gc_state', '');
        if ($rawDomainId === '' || $state === '') {
            return;
        }

        $expectedState = (string) $this->_backendSession->getData('getcookies_connect_state');
        if ($expectedState === '' || !hash_equals($expectedState, $state)) {
            return;
        }

        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', trim($rawDomainId), $matches)) {
            return;
        }

        $domainId = strtolower($matches[0]);
        $pluginToken = trim((string) $request->getParam('gc_plugin_token', ''));
        $this->configWriter->save('getcookie_settings/general/domain_id', $domainId);
        $this->configWriter->save('getcookie_settings/general/enabled', 1);
        if ($pluginToken !== '') {
            $this->configWriter->save('getcookie_settings/general/plugin_token', $this->encryptor->encrypt($pluginToken));
            $this->connectedPluginToken = $pluginToken;
        }
        $this->cacheTypeList->cleanType('config');
        $this->cacheTypeList->cleanType('full_page');
        $this->reinitableConfig->reinit();
        $this->_backendSession->unsetData('getcookies_connect_state');

        $this->justConnected = true;
        $this->connectedDomainId = $domainId;
    }

    /**
     * Get or generate a per-session CSRF state token.
     *
     * @return string
     */
    public function getConnectState()
    {
        $state = (string) $this->_backendSession->getData('getcookies_connect_state');
        if ($state === '') {
            $state = $this->mathRandom->getRandomString(32);
            $this->_backendSession->setData('getcookies_connect_state', $state);
        }

        return $state;
    }

    /**
     * Build 1-Click Connect URL.
     *
     * @return string
     */
    public function getConnectUrl()
    {
        $siteUrl = $this->getStoreBaseUrl();
        $callbackUrl = $this->getUrl('adminhtml/system_config/edit', ['section' => 'getcookie_settings']);

        return 'https://getcookies.co/connect-site?' . http_build_query([
            'platform' => 'magento',
            'site' => $siteUrl,
            'callback' => $callbackUrl,
            'state' => $this->getConnectState(),
        ]);
    }

    /**
     * Storefront base URL.
     *
     * @return string
     */
    public function getStoreBaseUrl()
    {
        try {
            return rtrim((string) $this->storeManager->getStore()->getBaseUrl(), '/') . '/';
        } catch (\Throwable $e) {
            return '/';
        }
    }

    /**
     * Preview URL (`?getcookies_preview=1`).
     *
     * @return string
     */
    public function getPreviewUrl()
    {
        return $this->getStoreBaseUrl() . '?getcookies_preview=1';
    }

    /**
     * Whether redirect callback just saved a Domain ID.
     *
     * @return bool
     */
    public function isJustConnected()
    {
        return $this->justConnected;
    }

    /**
     * Newly connected Domain ID.
     *
     * @return string
     */
    public function getConnectedDomainId()
    {
        return $this->connectedDomainId;
    }

    /**
     * Newly connected Plugin API Token (if provided by callback).
     *
     * @return string
     */
    public function getConnectedPluginToken()
    {
        return $this->connectedPluginToken;
    }
}
