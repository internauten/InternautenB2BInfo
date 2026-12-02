<?php

/**
 * Internauten B2B Info Module
 *
 * Displays a group message or the original selling price and the customer's
 * margin in the product price block for a configured B2B customer group.
 *
 * @author    die.internauten.ch
 * @copyright Copyright (c) 2026 die.internauten.ch GmbH
 * @license   MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class InternautenB2BInfo extends Module
{
    // Up to this quantity the exact stock is shown; above it only "In stock".
    public const STOCK_EXACT_MAX = 24;

    public function __construct()
    {
        $this->name = 'internautenb2binfo';
        $this->tab = 'pricing_promotion';
        $this->version = '1.4.1';
        $this->author = 'die.internauten.ch';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Internauten B2B Info');
        $this->description = $this->l('Display custom text on product pages for specific customer groups');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module?');
    }

    public function install()
    {
        $defaultMessage = [];
        $languages = Language::getLanguages(false);
        foreach ($languages as $language) {
            $defaultMessage[(int) $language['id_lang']] = $this->l('Special pricing for your group!');
        }

        return parent::install()
            && $this->registerHook('displayProductPriceBlock')
            && Configuration::updateValue('INTERNAUTENB2BINFO_GROUP_ID', 1)
            && Configuration::updateValue('INTERNAUTENB2BINFO_GROUP_MESSAGE', $defaultMessage, true)
            && Configuration::updateValue('INTERNAUTENB2BINFO_ENABLED', 1);
    }

    public function uninstall()
    {
        return parent::uninstall()
            && Configuration::deleteByName('INTERNAUTENB2BINFO_GROUP_ID')
            && Configuration::deleteByName('INTERNAUTENB2BINFO_GROUP_MESSAGE')
            && Configuration::deleteByName('INTERNAUTENB2BINFO_ENABLED');
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submit' . $this->name)) {
            $groupId = (int) Tools::getValue('INTERNAUTENB2BINFO_GROUP_ID');
            $enabled = (int) Tools::getValue('INTERNAUTENB2BINFO_ENABLED');
            $defaultLang = (int) Configuration::get('PS_LANG_DEFAULT');
            $languages = Language::getLanguages(false);
            $groupMessagesByLang = [];

            foreach ($languages as $language) {
                $idLang = (int) $language['id_lang'];
                $groupMessagesByLang[$idLang] = (string) Tools::getValue('INTERNAUTENB2BINFO_GROUP_MESSAGE_' . $idLang, '');
            }

            // Fallback for setups posting only the base field name.
            if (isset($groupMessagesByLang[$defaultLang]) && $groupMessagesByLang[$defaultLang] === '') {
                $baseMessage = Tools::getValue('INTERNAUTENB2BINFO_GROUP_MESSAGE', '');
                if (is_scalar($baseMessage) && $baseMessage !== '') {
                    $groupMessagesByLang[$defaultLang] = (string) $baseMessage;
                }
            }

            if (!$groupId || !Validate::isUnsignedId($groupId)) {
                $output .= $this->displayError($this->l('Invalid group ID'));
            } elseif (empty($groupMessagesByLang)) {
                $output .= $this->displayError($this->l('Invalid group message value'));
            } else {
                foreach ($groupMessagesByLang as $message) {
                    if (!Validate::isCleanHtml((string) $message)) {
                        $output .= $this->displayError($this->l('Invalid group message value'));

                        return $output . $this->displayForm();
                    }
                }

                Configuration::updateValue('INTERNAUTENB2BINFO_GROUP_ID', $groupId);
                Configuration::updateValue('INTERNAUTENB2BINFO_ENABLED', $enabled);
                Configuration::updateValue('INTERNAUTENB2BINFO_GROUP_MESSAGE', $groupMessagesByLang, true);
                $output .= $this->displayConfirmation($this->l('Settings updated successfully'));
            }
        }

        return $output . $this->displayForm();
    }

    public function displayForm()
    {
        // Get default language
        $defaultLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $languages = Language::getLanguages(false);
        foreach ($languages as &$language) {
            $language['is_default'] = ((int) $language['id_lang'] === $defaultLang);
        }
        unset($language);

        // Get all customer groups
        $groups = Group::getGroups($defaultLang);

        $groupOptions = [];
        foreach ($groups as $group) {
            $groupOptions[] = [
                'id' => $group['id_group'],
                'name' => $group['name']
            ];
        }

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Settings'),
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable module'),
                        'name' => 'INTERNAUTENB2BINFO_ENABLED',
                        'is_bool' => true,
                        'desc' => $this->l('Enable or disable the module'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Enabled')
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('Disabled')
                            ]
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Customer Group'),
                        'name' => 'INTERNAUTENB2BINFO_GROUP_ID',
                        'required' => true,
                        'options' => [
                            'query' => $groupOptions,
                            'id' => 'id',
                            'name' => 'name'
                        ],
                        'desc' => $this->l('Select the customer group that will see the message')
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Group message'),
                        'name' => 'INTERNAUTENB2BINFO_GROUP_MESSAGE',
                        'lang' => true,
                        'autoload_rte' => false,
                        'rows' => 3,
                        'cols' => 60,
                        'desc' => $this->l('Message shown for the selected customer group. You can define one text per language.')
                    ]
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right'
                ]
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = $defaultLang;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $languages;
        $helper->title = $this->displayName;
        $helper->show_toolbar = true;
        $helper->toolbar_scroll = true;
        $helper->submit_action = 'submit' . $this->name;

        $helper->fields_value['INTERNAUTENB2BINFO_GROUP_ID'] = Configuration::get('INTERNAUTENB2BINFO_GROUP_ID');
        $helper->fields_value['INTERNAUTENB2BINFO_ENABLED'] = Configuration::get('INTERNAUTENB2BINFO_ENABLED');
        foreach ($languages as $language) {
            $idLang = (int) $language['id_lang'];
            $helper->fields_value['INTERNAUTENB2BINFO_GROUP_MESSAGE'][$idLang] = Configuration::get('INTERNAUTENB2BINFO_GROUP_MESSAGE', $idLang);
        }

        return $helper->generateForm([$fieldsForm]);
    }

    public function hookDisplayProductPriceBlock($params)
    {
        // Check if module is enabled
        if (!Configuration::get('INTERNAUTENB2BINFO_ENABLED')) {
            return '';
        }

        if (!isset($params['product']) || !is_object($params['product'])) {
            return '';
        }

        $presentedProduct = $params['product'];

        // Check if we have the 'after_price' type
        if (isset($params['type']) && $params['type'] !== 'after_price') {
            return '';
        }

        $context = Context::getContext();

        if (!$this->isTargetGroupCustomer($context)) {
            return '';
        }

        // Check if product has specific price/discount using multiple methods
        $hasSpecificPrice = false;

        // Method 1: Check reduction_type
        if (isset($presentedProduct->reduction_type) && !empty($presentedProduct->reduction_type)) {
            $hasSpecificPrice = true;
        }

        // Method 2: Check reduction value
        if (isset($presentedProduct->reduction) && $presentedProduct->reduction > 0) {
            $hasSpecificPrice = true;
        }

        // Method 3: Check specific_prices array
        if (isset($presentedProduct->specific_prices) && !empty($presentedProduct->specific_prices)) {
            $hasSpecificPrice = true;
        }

        // Method 4: Check has_discount on product object
        if (isset($presentedProduct->product) && is_object($presentedProduct->product) && !empty($presentedProduct->product->has_discount)) {
            $hasSpecificPrice = true;
        }

        $regularPrice = null;
        $priceDiff = null;
        $message = null;

        // Do not show text if product has specific price
        if ($hasSpecificPrice) {
            // The presenter's regular_price still contains fixed group prices, so compute it without the group.
            $idDefaultGroup = (int) Configuration::get('PS_CUSTOMER_GROUP');
            $idCustomerGroup = (int) $context->customer->id_default_group;
            $idCustomer = (int) $context->customer->id;

            // Always show the regular price incl. VAT, regardless of the group's tax display setting.
            $regularGross = $this->calculatePrice($presentedProduct, $context, $idDefaultGroup, 0, false, true);

            // Resellers can reclaim input VAT, so the margin is based on net prices.
            $regularNet = $this->calculatePrice($presentedProduct, $context, $idDefaultGroup, 0, false, false);
            $customerNet = $this->calculatePrice($presentedProduct, $context, $idCustomerGroup, $idCustomer, true, false);

            if ($regularGross !== null) {
                $regularPrice = $this->formatPrice($regularGross, $context);

                if ($regularNet !== null && $customerNet !== null) {
                    $difference = Tools::ps_round($regularNet - $customerNet, $context->getComputingPrecision());
                    if ($difference > 0) {
                        $priceDiff = $this->formatPrice($difference, $context);
                    }
                }
            }
        } else {
            // Get the language-specific message with fallback to default language.
            $message = Configuration::get('INTERNAUTENB2BINFO_GROUP_MESSAGE', (int) $context->language->id);
            if ($message === false || $message === null || $message === '') {
                $message = Configuration::get('INTERNAUTENB2BINFO_GROUP_MESSAGE', (int) Configuration::get('PS_LANG_DEFAULT'));
            }
        }

        // Assign variables to template
        $this->context->smarty->assign([
            'group_message' => $message,
            'regular_price' => $regularPrice,
            'price_diff' => $priceDiff,
        ]);
        $this->assignStockInfo([
            'id_product' => (int) ($presentedProduct['id_product'] ?? 0),
            'id_product_attribute' => (int) ($presentedProduct['id_product_attribute'] ?? 0),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/displayproductpriceblock.tpl');
    }

    // Stock info for the product page and quick view; the theme-independent price block hook is used for it.
    private function assignStockInfo(array $presentedProductIds): void
    {
        $this->context->smarty->assign(['stock_show' => false, 'stock_quantity' => null, 'stock_available' => false]);

        $controller = $this->context->controller;
        if (!Configuration::get('PS_STOCK_MANAGEMENT') || !$controller instanceof ProductController) {
            return;
        }

        $idProduct = $presentedProductIds['id_product'];
        // Related-product miniatures on the product page also fire this hook; only the shown product gets stock info.
        if ($idProduct <= 0 || $idProduct !== (int) Tools::getValue('id_product')) {
            return;
        }

        $quantity = (int) StockAvailable::getQuantityAvailableByProduct($idProduct, $presentedProductIds['id_product_attribute']);

        $this->context->smarty->assign([
            'stock_show' => true,
            'stock_quantity' => $quantity > 0 && $quantity <= self::STOCK_EXACT_MAX ? $quantity : null,
            'stock_available' => $quantity > 0,
        ]);
    }

    // True if the logged-in customer's main (default) group is the configured B2B group.
    private function isTargetGroupCustomer(Context $context): bool
    {
        if (!$context->customer || !$context->customer->isLogged()) {
            return false;
        }

        return (int) $context->customer->id_default_group === (int) Configuration::get('INTERNAUTENB2BINFO_GROUP_ID');
    }

    /**
     * Calculates the unit price for the given group. Without reductions it returns
     * the regular selling price, with reductions the price the customer pays.
     */
    private function calculatePrice(
        object $presentedProduct,
        Context $context,
        int $idGroup,
        int $idCustomer,
        bool $useReductions,
        bool $withTax
    ): ?float {
        $idProduct = isset($presentedProduct->id_product) ? (int) $presentedProduct->id_product : 0;
        if ($idProduct <= 0) {
            return null;
        }

        $idProductAttribute = isset($presentedProduct->id_product_attribute) ? (int) $presentedProduct->id_product_attribute : 0;
        $idCurrency = Validate::isLoadedObject($context->currency) ? (int) $context->currency->id : (int) Currency::getDefaultCurrencyId();

        $idAddress = null;
        if (Validate::isLoadedObject($context->cart)) {
            $idAddress = (int) $context->cart->{Configuration::get('PS_TAX_ADDRESS_TYPE')};
        }
        $address = Address::initialize($idAddress, true);

        $useTax = $withTax && (bool) Configuration::get('PS_TAX');

        $specificPriceOutput = null;
        $price = Product::priceCalculation(
            (int) $context->shop->id,
            $idProduct,
            $idProductAttribute,
            (int) $address->id_country,
            (int) $address->id_state,
            (string) $address->postcode,
            $idCurrency,
            $idGroup,
            1,
            $useTax,
            6,
            false,
            $useReductions,
            true,
            $specificPriceOutput,
            $useReductions,
            $idCustomer
        );

        return is_numeric($price) ? (float) $price : null;
    }

    private function formatPrice(float $amount, Context $context): ?string
    {
        $locale = $context->getCurrentLocale();
        if ($locale === null || !Validate::isLoadedObject($context->currency)) {
            return null;
        }

        return $locale->formatPrice($amount, $context->currency->iso_code);
    }
}
