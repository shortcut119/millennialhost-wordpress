(function ($) {
    'use strict';

    // ==========================================
    // CHECK IF IN ELEMENTOR EDITOR
    // ==========================================
    const isElementorEditor = () => {
        return typeof elementor !== 'undefined' || 
               window.location.href.includes('elementor-preview') ||
               document.body.classList.contains('elementor-editor-active');
    };
    
    if (isElementorEditor()) {
        console.log('WHMCS VPS Plans: Disabled in Elementor editor for performance');
        return;
    }

    // ==========================================
    // UTILITY: SLUGIFY (FOR TEXT-BASED HASHES)
    // ==========================================
    const slugify = (text) => {
        if (!text) return '';
        return text.toString().toLowerCase()
            .replace(/,\s*[a-z]{2}$/i, '')
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '');
    };

    // ==========================================
    // AJAX LOADER FUNCTION (SUPPORTS MULTIPLE CONTAINERS)
    // ==========================================
    const loadPlansForContainer = (container) => {
        if (container.hasClass('plans-loaded')) return;
        
        container.addClass('plans-loading');
        const data = {
            action: 'load_whmcs_plans',
            security: whmcsAjax.nonce,
            group_id: container.data('group'),
            product_id: container.data('pid'),
            module: container.data('module'),
            stock: container.data('stock')
        };

        $.ajax({
            url: whmcsAjax.ajaxurl,
            type: 'POST',
            data: data,
            success: function(response) {
                const uniqueDataId = 'whmcs-raw-data-' + container.attr('id');
                $('#' + uniqueDataId).remove();
                $('body').append('<div id="' + uniqueDataId + '" style="display:none;">' + response + '</div>');
                
                const rawContainer = document.getElementById(uniqueDataId);
                
                if(rawContainer) {
                    const parentTab = container.closest('.skyrise_company-vps-tab-content')[0];
                    initializeWHMCSPlans(rawContainer, parentTab);
                    
                    container.hide();
                    container.removeClass('plans-loading');
                    container.addClass('plans-loaded');
                    
                    // Prices are already formatted inside initializeWHMCSPlans(targetContainer).
                }
            },
            error: function() {
                container.removeClass('plans-loading');
                container.html('<div class="whmcs-error"><p>Error loading plans. Please refresh the page.</p></div>');
            }
        });
    };

    const loadAllContainersInTab = (tabContent) => {
        const containers = $(tabContent).find('.whmcs-plans-container');
        containers.each(function(index) {
            const container = $(this);
            setTimeout(() => {
                if (!container.hasClass('plans-loaded') && !container.hasClass('plans-loading')) {
                    loadPlansForContainer(container);
                }
            }, index * 100);
        });
    };

    // ==========================================
    // PRICE FORMATTING
    // ==========================================
    const formatPrices = (container = document) => {
        const prices = container.querySelectorAll(".pricing-plan-price .elementor-heading-title");
        
        for (const el of prices) {
            if (el.querySelector('.mo-text, .yr-text')) continue;
            
            const pricingCard = el.closest('.skyrise_company-plan-item');
            let pricingType = 'monthly';
            
            if (pricingCard) {
                const priceSource = pricingCard.querySelector('.whmcs-price-annually, .whmcs-price-monthly');
                if (priceSource) {
                    pricingType = priceSource.classList.contains('whmcs-price-annually') ? 'annually' : 'monthly';
                } else {
                    const planElement = pricingCard.querySelector('[data-pricing-type]');
                    if (planElement) {
                        pricingType = planElement.getAttribute('data-pricing-type');
                    }
                }
            }
            
            const originalPrice = el.textContent.trim();
            el.setAttribute('data-original', originalPrice);
            el.innerHTML = pricingType === 'annually' 
                ? `${originalPrice}<wbr><span class="yr-text">/yr</span>`
                : `${originalPrice}<wbr><span class="mo-text">/mo</span>`;
        }
        
        const mobileTypeDivs = container.querySelectorAll(".pricing-plan-price-type .elementor-heading-title");
        for (const el of mobileTypeDivs) {
            const pricingCard = el.closest('.skyrise_company-plan-item');
            let pricingType = 'monthly';
            
            if (pricingCard) {
                const priceSource = pricingCard.querySelector('.whmcs-price-annually, .whmcs-price-monthly');
                if (priceSource) {
                    pricingType = priceSource.classList.contains('whmcs-price-annually') ? 'annually' : 'monthly';
                } else {
                    const planElement = pricingCard.querySelector('[data-pricing-type]');
                    if (planElement) {
                        pricingType = planElement.getAttribute('data-pricing-type');
                    }
                }
            }
            
            el.textContent = pricingType === 'annually' ? 'per year' : 'per month';
        }
    };

    // ==========================================
    // UTILITY FUNCTIONS
    // ==========================================
    const debounce = (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    };

    // ==========================================
    // SOFT TRANSITION STYLES (shared with dedicated)
    // ==========================================
    const injectPlanTransitionStyles = () => {
        if (document.getElementById('whmcs-plan-transitions')) return;
        const style = document.createElement('style');
        style.id = 'whmcs-plan-transitions';
        style.textContent = `
            .skyrise_company-plan-item {
                opacity: 1;
                transform: translateY(0);
                transition: opacity 220ms ease-out, transform 220ms ease-out;
            }
            .skyrise_company-plan-item.js-hidden {
                opacity: 0;
                transform: translateY(8px);
            }
        `;
        document.head.appendChild(style);
    };

    const countryCapitalizations = {
        'usa': 'USA',
        'uk': 'United Kingdom',
        'hk': 'Hong Kong',
        'hongkong': 'Hong Kong',
        'hong kong': 'Hong Kong',
        'united states': 'United States',
        'united kingdom': 'United Kingdom',
        'netherlands': 'Netherlands',
        'holland': 'Netherlands',
        'norway': 'Norway',
        'norge': 'Norway',
        'switzerland': 'Switzerland',
        'swiss': 'Switzerland',
        'ch': 'Switzerland',
        'utah': 'USA (Utah)'
    };

    const capitalizeCountry = (location) => {
        if (!location) return location;

        const parts = location.split(',').map(part => part.trim());
        return parts.map(part => {
            const lower = part.toLowerCase();
            return countryCapitalizations[lower] || 
                   part.split(' ').map(word => 
                       word.charAt(0).toUpperCase() + word.slice(1).toLowerCase()
                   ).join(' ');
        }).join(', ');
    };

    /**
     * Derive a safe display location string using data-* metadata first,
     * with a conservative fallback to the original text-based location.
     */
    const getDisplayLocation = (card, fallbackText) => {
        if (!card) return fallbackText || 'Location not specified';

        const dataset = card.dataset || {};
        const rawLocationKey = dataset.locationKey || '';
        const rawCountry = dataset.country || '';
        const rawState = dataset.state || '';
        const rawCity = dataset.city || '';
        const rawLocationText = dataset.locationRaw || fallbackText || '';

        // Prefer structured pieces when available.
        if (rawCity || rawState || rawCountry) {
            const parts = [];
            if (rawCity) parts.push(rawCity);
            if (rawState) parts.push(rawState);
            if (rawCountry) parts.push(rawCountry);
            return parts.join(', ');
        }

        // If we have a location key but no explicit pieces, fall back to key and text.
        if (rawLocationKey) {
            return capitalizeCountry(rawLocationText || rawLocationKey.replace(/_/g, ' '));
        }

        // Original behavior: rely on the text content and capitalization.
        return capitalizeCountry(rawLocationText) || 'Location not specified';
    };

    // ==========================================
    // WHMCS PLANS INITIALIZATION
    // ==========================================
    const extract = (parent, selector, defaultValue = '') => {
        try {
            const el = parent.querySelector(selector);
            return el ? el.textContent.trim() : defaultValue;
        } catch (error) {
            return defaultValue;
        }
    };

    const fillHeading = (wrapper, value, fallbackText = 'N/A') => {
        if (!wrapper) return;
        const heading = wrapper.querySelector("h2.elementor-heading-title");
        if (heading) {
            heading.textContent = value || fallbackText;
        }
    };

    const isOutOfStock = (planCard) => planCard.classList.contains('pricing-plan-out-of-stock');

    const prefetchOtherVpsTabs = () => {
        const tabs = document.querySelectorAll('.skyrise_company-vps-tab');
        for (const tab of tabs) {
            const tabId = tab.getAttribute('data-tab');
            if (!tabId || processedTabs[tabId]) {
                continue;
            }
            const content = document.getElementById(tabId);
            if (!content) {
                continue;
            }
            loadAllContainersInTab(content);
            processedTabs[tabId] = true;
        }
    };

    const scheduleVpsPrefetch = () => {
        if (vpsPrefetchScheduled) return;
        vpsPrefetchScheduled = true;

        const runner = () => {
            prefetchOtherVpsTabs();
        };

        if ('requestIdleCallback' in window) {
            requestIdleCallback(runner, { timeout: 2000 });
        } else {
            setTimeout(runner, 1000);
        }
    };

    const initializeWHMCSPlans = async (container, parentTab = null) => {
        const cards = container.querySelectorAll(".whmcs-plan-card");
        if (!cards.length) return;

        const activeTab = parentTab || document.querySelector('.skyrise_company-vps-tab-content.skyrise_company-vps-active');

        if (!activeTab) {
            console.error('No active VPS tab found');
            return;
        }

        const template = activeTab.querySelector(".pricing-plan-template");
        const targetContainer = activeTab.querySelector("#pricing-plans");

        if (!template || !targetContainer) return;

        template.style.display = "none";

        const pauseForBrowser = () => new Promise(resolve => requestAnimationFrame(resolve));

        const availableCards = Array.from(cards).filter(card => !isOutOfStock(card));

        const CHUNK_SIZE = 10;

        for (let i = 0; i < availableCards.length; i += CHUNK_SIZE) {
            const chunk = availableCards.slice(i, i + CHUNK_SIZE);
            const fragment = document.createDocumentFragment();

            for (const card of chunk) {
                const clone = template.cloneNode(true);
                clone.style.display = "flex";

                let pricingType = 'monthly';
                const priceElement = card.querySelector('.whmcs-price-annually, .whmcs-price-monthly');
                if (priceElement) {
                    pricingType = priceElement.classList.contains('whmcs-price-annually') ? 'annually' : 'monthly';
                } else {
                    pricingType = extract(card, ".whmcs-pricing-type", "monthly");
                }
                clone.setAttribute('data-pricing-type', pricingType);

                let locationText = '';
                const locationElement = card.querySelector('.whmcs-location');
                if (locationElement) locationText = locationElement.textContent.trim();
                const displayLocation = getDisplayLocation(card, locationText);

                const fieldsToFill = [
                    { selector: ".pricing-plan-title", source: ".whmcs-title" },
                    { selector: ".pricing-plan-cpu", source: ".whmcs-cpu" },
                    { selector: ".pricing-plan-cpu-score", source: ".whmcs-cpu-score" },
                    { selector: ".pricing-plan-speed", source: ".whmcs-speed" },
                    { selector: ".pricing-plan-ram", source: ".whmcs-ram" },
                    { selector: ".pricing-plan-storage", source: ".whmcs-storage" },
                    { selector: ".pricing-plan-bandwidth", source: ".whmcs-bandwidth" },
                    { selector: ".pricing-plan-location", source: ".whmcs-location", value: displayLocation }
                ];

                fieldsToFill.forEach(field => {
                    const tmplEl = clone.querySelector(field.selector);
                    if (tmplEl) fillHeading(tmplEl, field.value || extract(card, field.source));
                });

                const priceText = extract(card, ".whmcs-price");
                const priceWrapper = clone.querySelector(".pricing-plan-price");
                fillHeading(priceWrapper, priceText);
                
                if (priceElement && priceWrapper) {
                    if (priceElement.classList.contains('whmcs-price-annually')) {
                        priceWrapper.classList.add('whmcs-price-annually');
                    } else if (priceElement.classList.contains('whmcs-price-monthly')) {
                        priceWrapper.classList.add('whmcs-price-monthly');
                    }
                }

                const iconListMappings = [
                    { iconListClass: ".pricing-plan-cpu-list", source: ".whmcs-cpu", prefix: "CPU: " },
                    { iconListClass: ".pricing-plan-ram-list", source: ".whmcs-ram", prefix: "RAM: " },
                    { iconListClass: ".pricing-plan-storage-list", source: ".whmcs-storage", prefix: "Storage: " },
                    { iconListClass: ".pricing-plan-bandwidth-list", source: ".whmcs-bandwidth", prefix: "Bandwidth: " },
                    { iconListClass: ".pricing-plan-speed-list", source: ".whmcs-speed", prefix: "Speed: " },
                    { iconListClass: ".pricing-plan-location-list", source: ".whmcs-location", prefix: "Location: ", value: displayLocation }
                ];

                iconListMappings.forEach(mapping => {
                    const iconListElement = clone.querySelector(mapping.iconListClass);
                    if (iconListElement) {
                        let value = mapping.value || extract(card, mapping.source);
                        if (mapping.source === ".whmcs-storage" && value) {
                            value = value.replace(/\s*Storage\s*$/i, '').trim();
                        }
                        
                        if (value) {
                            const textSelectors = [
                                '.elementor-icon-list-text',
                                '.elementor-icon-list-item .elementor-icon-list-text',
                                '.elementor-repeater-item .elementor-icon-list-text'
                            ];
                            let textElement = null;
                            for (const s of textSelectors) {
                                textElement = iconListElement.querySelector(s);
                                if (textElement) break;
                            }
                            if (textElement) {
                                textElement.textContent = (mapping.prefix || '') + value;
                            }
                        } else {
                            iconListElement.style.display = 'none';
                        }
                    }
                });

                const deployWrapper = clone.querySelector(".pricing-plan-deploy-button");
                const deploySource = card.querySelector(".whmcs-deploy-button");
                if (deployWrapper && deploySource) {
                    const innerBtn = deployWrapper.querySelector("a.elementor-button");
                    if (innerBtn) innerBtn.href = deploySource.href;
                }

                const billingEl = clone.querySelector(".vps-plan-billing-period");
                if (billingEl) billingEl.textContent = pricingType === 'annually' ? 'per year' : 'per month';

                clone.classList.add("skyrise_company-plan-item", "js-hidden");
                
                fragment.appendChild(clone);
            }

            targetContainer.appendChild(fragment);
            await pauseForBrowser();
            // Trigger a smooth fade/slide-in for newly created cards.
            requestAnimationFrame(() => {
                const hidden = targetContainer.querySelectorAll('.skyrise_company-plan-item.js-hidden');
                hidden.forEach(el => el.classList.remove('js-hidden'));
            });
        }

        if (targetContainer) {
            formatPrices(targetContainer);
        }
    };

    const processedTabs = {};
    let vpsPrefetchScheduled = false;

    // ==========================================
    // TAB LOGIC WITH HASH NAVIGATION
    // ==========================================
    const skyrisevpsContents = document.querySelectorAll('.skyrise_company-vps-tab-content');

    const activatevpsTab = (tabElement, updateHash = true) => {
        const allTabs = document.querySelectorAll('.skyrise_company-vps-tab');
        const tabId = tabElement.getAttribute('data-tab');
        const tabText = tabElement.textContent.trim();

        for (const tab of allTabs) {
            tab.classList.remove('skyrise_company-vps-active');
        }

        for (const tab of document.querySelectorAll(`.skyrise_company-vps-tab[data-tab="${tabId}"]`)) {
            tab.classList.add('skyrise_company-vps-active');
        }

        for (const content of skyrisevpsContents) {
            content.classList.remove('skyrise_company-vps-active');
        }

        const targetContent = document.getElementById(tabId);
        if (targetContent) {
            targetContent.classList.add('skyrise_company-vps-active');
            
            if (!processedTabs[tabId]) {
                loadAllContainersInTab(targetContent);
                processedTabs[tabId] = true;
            }

            scheduleVpsPrefetch();
        }

        if (updateHash && history.pushState) {
            const hash = slugify(tabText);
            const newState = { tab: hash };
            history.pushState(newState, '', '#' + hash);
        }
    };

    // ==========================================
    // HASH NAVIGATION (TEXT-BASED)
    // ==========================================
    const parseHash = () => {
        const hash = window.location.hash.slice(1);
        if (!hash) return null;
        return { location: hash };
    };

    const getTabIdFromHash = (locationHash) => {
        if (!locationHash) return null;
        const normalizedHash = locationHash.toLowerCase();
        
        const tabs = document.querySelectorAll('.skyrise_company-vps-tab');
        for (const tab of tabs) {
            const tabSlug = slugify(tab.textContent);
            if (tabSlug === normalizedHash) {
                return tab.getAttribute('data-tab');
            }
        }
        return null;
    };

    const handleHashNavigation = () => {
        const hashData = parseHash();
        if (!hashData) return false;
        
        const { location } = hashData;
        
        if (location) {
            const tabId = getTabIdFromHash(location);
            
            if (tabId) {
                const tab = document.querySelector(`.skyrise_company-vps-tab[data-tab="${tabId}"]`);
                if (tab) {
                    activatevpsTab(tab, false);
                    return true;
                }
            }
        }
        return false;
    };

    // Listen to popstate for browser back/forward
    window.addEventListener('popstate', (e) => {
        if (e.state && e.state.tab) {
            handleHashNavigation();
        }
    });

    const initSkyriseTabs = (skipInitialActivation = false) => {
        for (const tab of document.querySelectorAll('.skyrise_company-vps-tab')) {
            tab.addEventListener('click', () => activatevpsTab(tab, true), { passive: true });
        }

        if (!skipInitialActivation) {
            const activeTab = document.querySelector('.skyrise_company-vps-tab.skyrise_company-vps-active');
            if (activeTab) activatevpsTab(activeTab, false);
            else {
                const firstTab = document.querySelector('.skyrise_company-vps-tab');
                if (firstTab) activatevpsTab(firstTab, false);
            }
        }

        const showMoreBtn = document.getElementById('skyrise_company-vps-showMore');
        const hiddenTabs = document.querySelectorAll('.skyrise_company-vps-mobile-tabs .skyrise_company-vps-hidden-tab');
        if (showMoreBtn && hiddenTabs.length) {
            showMoreBtn.addEventListener('click', function () {
                const expanded = this.getAttribute('aria-expanded') === 'true';
                hiddenTabs.forEach(tab => tab.classList.toggle('skyrise_company-vps-hidden-tab'));
                this.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                this.innerHTML = expanded
                    ? 'Tap to show more <svg class="skyrise_company-vps-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>'
                    : 'Tap to show less <svg class="skyrise_company-vps-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"></path></svg>';
            }, { passive: true });
        }
    };

    // ==========================================
    // INITIALIZATION
    // ==========================================
    const initAll = () => {
        // Mark pages that actually render VPS tabs (works for Elementor shortcode pages too)
        if (document.querySelector('.skyrise_company-vps-tabs-wrapper')) {
            document.body.classList.add('whmcs-vps-page');
        }

        formatPrices();
        injectPlanTransitionStyles();
        
        const hashHandled = handleHashNavigation();
        
        initSkyriseTabs(hashHandled);
    };

    if ('requestIdleCallback' in window) {
        requestIdleCallback(initAll, { timeout: 1000 });
    } else {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            setTimeout(initAll, 1);
        }
    }

})(jQuery);