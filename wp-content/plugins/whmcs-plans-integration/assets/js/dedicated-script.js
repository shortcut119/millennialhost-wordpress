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
        console.log('WHMCS Plans: Disabled in Elementor editor for performance');
        return;
    }

    // ==========================================
    // GLOBAL STATE
    // ==========================================
    let currentPlanFilter = 'all';
    let currentCityFilter = 'usa-all';
    let dedicatedPrefetchScheduled = false;
    
    const domCache = {
        cityHeading: null,
        desktopContainer: null,
        moreAffordableSection: null,
        init() {
            this.cityHeading = document.getElementById('cityHeading');
            const activeTab = document.querySelector('.skyrise_company-dedicated-tab-content.skyrise_company-dedicated-active');
            this.desktopContainer = activeTab ? activeTab.querySelector('.pricing-plans-desktop') : null;
            this.moreAffordableSection = document.querySelector('.more-affordable-sr');
        }
    };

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
    // AJAX LOADER FUNCTION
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
                    const parentTab = container.closest('.skyrise_company-dedicated-tab-content')[0];
                    initializeWHMCSPlans(rawContainer, parentTab);
                    
                    container.hide();
                    container.removeClass('plans-loading');
                    container.addClass('plans-loaded');
                    
                    debouncedApplyFiltersAfterLoad();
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
        containers.each(function() {
            const container = $(this);
            if (!container.hasClass('plans-loaded') && !container.hasClass('plans-loading')) {
                loadPlansForContainer(container);
            }
        });
    };

    const prefetchOtherDedicatedTabs = () => {
        const activeTabEl = document.querySelector('.skyrise_company-dedicated-tab.skyrise_company-dedicated-active');
        const activeTabId = activeTabEl ? activeTabEl.getAttribute('data-tab') : null;
        const allTabs = document.querySelectorAll('.skyrise_company-dedicated-tab');

        for (const tab of allTabs) {
            const tabId = tab.getAttribute('data-tab');
            if (!tabId || tabId === activeTabId) continue;

            const content = document.getElementById(tabId);
            if (!content) continue;

            loadAllContainersInTab(content);
        }
    };

    const scheduleDedicatedPrefetch = () => {
        if (dedicatedPrefetchScheduled) return;
        dedicatedPrefetchScheduled = true;

        const runner = () => {
            prefetchOtherDedicatedTabs();
        };

        if ('requestIdleCallback' in window) {
            requestIdleCallback(runner, { timeout: 2000 });
        } else {
            setTimeout(runner, 1000);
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

    const debouncedApplyFiltersAfterLoad = debounce(() => {
        domCache.init();
        applyFilters();
        if (domCache.desktopContainer && !domCache.desktopContainer._filterObserver) {
            setupFilterObserver(domCache.desktopContainer);
        }
        const tabContent = domCache.desktopContainer && domCache.desktopContainer.closest('.skyrise_company-dedicated-tab-content');
        if (tabContent) tabContent.classList.remove('skyrise_company-plans-loading');
    }, 120);

    const generateUSACityClass = (locationText) => {
        if (!locationText) return '';
        const cleanedLocation = locationText
            .replace(/,?\s*usa$/i, '')
            .replace(/^usa,?\s*/i, '')
            .trim();
        if (!cleanedLocation) return '';
        
        return `usa-${cleanedLocation
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '')}`;
    };

    /**
     * Derive the USA location class (e.g. "usa-chicago") using data-* metadata first,
     * with a safe fallback to text-based parsing when necessary.
     */
    const getUSALocationClass = (card, locationElement) => {
        if (!card) return '';

        const dataset = card.dataset || {};
        const rawCountry = dataset.country || '';
        const rawCity = dataset.city || '';
        const rawLocationKey = dataset.locationKey || '';
        const rawLocationText = dataset.locationRaw || (locationElement ? locationElement.textContent.trim() : '');

        const lowerCountry = rawCountry.toLowerCase();
        let sourceCity = '';

        // Prefer explicit city metadata when country is clearly USA.
        if (lowerCountry === 'usa' || lowerCountry === 'united states' || lowerCountry === 'united states of america') {
            if (rawCity) {
                sourceCity = rawCity;
            } else if (rawLocationKey && rawLocationKey.toLowerCase().startsWith('usa_')) {
                sourceCity = rawLocationKey.slice(4).replace(/_/g, ' ');
            } else if (rawLocationText) {
                sourceCity = rawLocationText;
            }
        } else if (rawLocationKey && rawLocationKey.toLowerCase().startsWith('usa_')) {
            // If the registry key is clearly USA-based, trust it even without country metadata.
            sourceCity = rawLocationKey.slice(4).replace(/_/g, ' ');
        } else if (rawLocationText && rawLocationText.toLowerCase().includes('usa')) {
            // Last resort: fall back to the original text-based behavior.
            sourceCity = rawLocationText;
        }

        if (!sourceCity) return '';
        return generateUSACityClass(sourceCity);
    };

    const isHighBandwidth = (bandwidthText) => {
        if (!bandwidthText) return false;
        const match = bandwidthText.toLowerCase().trim().match(/(\d+(?:\.\d+)?)\s*(gbps|mbps)/i);
        if (!match) return false;
        const value = parseFloat(match[1]);
        const gbpsValue = match[2].toLowerCase() === 'mbps' ? value / 1000 : value;
        return gbpsValue >= 10;
    };

    /**
     * Detect Big Storage from storage specs text (e.g. "400 GB SSD + 6 & 18 TB HDDs").
     * Returns true when capacity indicates large storage: 4+ TB total or multiple TB drives.
     */
    const isBigStorageFromSpecs = (storageText) => {
        if (!storageText || typeof storageText !== 'string') return false;
        const lower = storageText.toLowerCase().trim();
        const tbMatches = lower.match(/(\d+(?:\.\d+)?)\s*tb/g);
        if (!tbMatches) return false;
        let totalTB = 0;
        for (const m of tbMatches) {
            const val = parseFloat(m.replace(/\s*tb/gi, ''));
            if (!isNaN(val)) totalTB += val;
        }
        return totalTB >= 4 || tbMatches.length >= 2;
    };

    /**
     * Parse displayed price to a numeric value for sorting (raw amount only, no conversion).
     * @param {string} priceText - e.g. "$39.00" or "$249.00"
     * @returns {number} The price number as shown
     */
    const parsePriceNumber = (priceText) => {
        if (!priceText) return 0;
        return parseFloat(priceText.replace(/[$,]/g, '')) || 0;
    };

    /**
     * Format price without decimal places (e.g. "$39.00" -> "$39").
     */
    const formatPriceNoDecimals = (priceText) => {
        if (!priceText) return priceText;
        const num = parseFloat(priceText.replace(/[$,]/g, '')) || 0;
        const rounded = Math.round(num);
        const currencyMatch = priceText.match(/^[^\d]*/);
        const currency = currencyMatch ? currencyMatch[0] : '$';
        return currency + rounded;
    };

    const countryCapitalizations = {
        'usa': 'USA', 'uk': 'United Kingdom', 'hk': 'Hong Kong', 'hongkong': 'Hong Kong',
        'hong kong': 'Hong Kong', 'united states': 'United States', 'united kingdom': 'United Kingdom',
        'netherlands': 'Netherlands', 'holland': 'Netherlands', 'norway': 'Norway',
        'norge': 'Norway', 'switzerland': 'Switzerland', 'swiss': 'Switzerland', 'ch': 'Switzerland'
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

    const updateCityHeading = (filterValue, buttonText) => {
        if (domCache.cityHeading) {
            domCache.cityHeading.textContent = `Plans available in ${buttonText}`;
        }
    };

    // ==========================================
    // SOFT TRANSITION STYLES
    // ==========================================
    const injectPlanTransitionStyles = () => {
        if (document.getElementById('whmcs-plan-transitions')) return;
        const style = document.createElement('style');
        style.id = 'whmcs-plan-transitions';
        style.textContent = `
            .skyrise_company-plan-item.js-hidden {
                display: none !important;
            }
        `;
        document.head.appendChild(style);
    };

    // ==========================================
    // PRICE FORMATTING
    // ==========================================
    const formatPrices = (container = document) => {
        const prices = container.querySelectorAll(".pricing-plan-price .elementor-heading-title, .pricing-plan-price-mobile .elementor-heading-title");
        for (const el of prices) {
            if (el.querySelector('.mo-text, .yr-text')) continue;
            const pricingCard = el.closest('.skyrise_company-plan-item');
            const isMobile = el.closest('.pricing-plan-price-mobile');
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
            const yrSuffix = isMobile ? 'per year' : '/yr';
            const moSuffix = isMobile ? 'per month' : '/mo';
            el.innerHTML = pricingType === 'annually' 
                ? `${originalPrice}<wbr><span class="yr-text">${yrSuffix}</span>`
                : `${originalPrice}<wbr><span class="mo-text">${moSuffix}</span>`;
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
    // MORE AFFORDABLE SECTION
    // ==========================================
    const cloneMoreAffordableSection = () => {
        if (!domCache.moreAffordableSection) return null;
        const clonedSection = domCache.moreAffordableSection.cloneNode(true);
        clonedSection.classList.remove('elementor-hidden-tablet', 'elementor-hidden-mobile', 'elementor-hidden-desktop');
        clonedSection.style.display = 'block';
        clonedSection.classList.add('more-affordable-sr-clone');
        return clonedSection;
    };

    /**
     * When USA "All" is selected: remove duplicate plans (same product+location) and sort
     * all USA plans by price ascending. Keeps desktop and mobile in sync.
     * Uses .skyrise_company-plan-item (template wrappers) for both — they hold data-sort-price.
     */
    const dedupeAndSortUSAPlans = () => {
        const usaTab = document.getElementById('skyrise_company-dedicated-usa');
        if (!usaTab || !usaTab.classList.contains('skyrise_company-dedicated-active')) return;
        if (currentCityFilter !== 'usa-all') return;

        const desktopContainer = usaTab.querySelector('.pricing-plans-desktop');
        const mobileContainer = usaTab.querySelector('.pricing-plans-mobile');
        if (!desktopContainer) return;

        const desktopItems = Array.from(desktopContainer.querySelectorAll('.skyrise_company-plan-item'));
        const mobileItems = mobileContainer ? Array.from(mobileContainer.querySelectorAll('.skyrise_company-plan-item')) : [];

        const seen = new Set();
        const keptDesktop = [];
        const keptMobile = [];
        for (let i = 0; i < desktopItems.length; i++) {
            const el = desktopItems[i];
            const pid = (el.dataset?.productId || '').toString();
            const loc = (el.dataset?.locationKey || '').toString();
            let key = pid + '|' + loc;
            if (!pid && !loc) key = 'legacy-' + i;
            if (seen.has(key)) continue;
            seen.add(key);
            keptDesktop.push(el);
            if (mobileItems[i]) keptMobile.push(mobileItems[i]);
        }

        const byPrice = (a, b) => (parseFloat(a.dataset?.sortPrice) || 0) - (parseFloat(b.dataset?.sortPrice) || 0);
        keptDesktop.sort(byPrice);
        keptMobile.sort(byPrice);

        desktopItems.forEach((el) => { if (!keptDesktop.includes(el)) el.remove(); });
        keptDesktop.forEach((node) => desktopContainer.appendChild(node));
        if (mobileContainer && mobileItems.length) {
            mobileItems.forEach((el) => { if (!keptMobile.includes(el)) el.remove(); });
            keptMobile.forEach((node) => mobileContainer.appendChild(node));
        }
    };

    const repositionMoreAffordableSection = (targetContainer) => {
        if (!targetContainer || !targetContainer.classList.contains('pricing-plans-desktop')) return;
        const existingClones = targetContainer.querySelectorAll('.more-affordable-sr-clone');
        for (const clone of existingClones) {
            clone.remove();
        }

        const allPlans = Array.from(targetContainer.querySelectorAll('.skyrise_company-plan-item'));
        const visiblePlans = allPlans.filter(plan => 
            window.getComputedStyle(plan).display !== 'none'
        );
        const visibleCount = visiblePlans.length;

        if (visibleCount <= 4) {
            const moreAffordableSection = cloneMoreAffordableSection();
            if (moreAffordableSection) {
                targetContainer.appendChild(moreAffordableSection);
            }
        } else {
            const fourthVisiblePlan = visiblePlans[3];
            if (fourthVisiblePlan) {
                const moreAffordableSection = cloneMoreAffordableSection();
                if (moreAffordableSection) {
                    fourthVisiblePlan.parentNode.insertBefore(
                        moreAffordableSection, 
                        fourthVisiblePlan.nextSibling
                    );
                }
            }
        }
    };

    const debouncedReposition = debounce(() => {
        if (domCache.desktopContainer) {
            repositionMoreAffordableSection(domCache.desktopContainer);
        }
    }, 50);

    const setupFilterObserver = (targetContainer) => {
        if (!targetContainer) return;
        const observer = new MutationObserver((mutations) => {
            const shouldReposition = mutations.some(mutation => 
                mutation.type === 'attributes' && 
                (mutation.attributeName === 'style' || mutation.attributeName === 'class')
            );
            if (shouldReposition) debouncedReposition();
        });
        
        const planItems = targetContainer.querySelectorAll('.skyrise_company-plan-item');
        for (const plan of planItems) {
            observer.observe(plan, { attributes: true, attributeFilter: ['style', 'class'] });
        }
        targetContainer._filterObserver = observer;
    };

    /**
     * Check if a plan is in USA. Excludes plans that clearly indicate non-USA locations
     * (e.g. Switzerland) even when they appear in the USA tab due to shared group_ids.
     */
    const isUSAPlan = (item) => {
        const locationRaw = (item.dataset?.locationRaw || '').toLowerCase();
        const country = (item.dataset?.country || '').toLowerCase();
        const locationStr = locationRaw + ' ' + country;

        const nonUSACountries = ['switzerland', 'swiss', 'netherlands', 'holland', 'norway', 'norge', 'uk', 'united kingdom', 'hong kong', 'hongkong'];
        if (nonUSACountries.some(term => locationStr.includes(term))) return false;

        const classes = Array.from(item.classList);
        if (classes.some(c => c.startsWith('usa-'))) return true;
        return /^(usa|united states|united states of america)$/.test(country.trim());
    };

    /**
     * Check if a plan matches the given tab's location (e.g. Switzerland, Norway).
     * When location data is empty, show the plan (it was loaded in this tab's containers).
     */
    const planMatchesTabLocation = (item, tabId) => {
        const locationRaw = (item.dataset?.locationRaw || '').toLowerCase();
        const country = (item.dataset?.country || '').toLowerCase();
        const locationStr = (locationRaw + ' ' + country).trim();

        if (tabId === 'skyrise_company-dedicated-usa') return isUSAPlan(item);
        if (tabId === 'skyrise_company-dedicated-switzerland') {
            if (!locationStr) return true;
            if (/switzerland|swiss|ch\b/.test(locationStr)) return true;
            return false;
        }
        if (tabId === 'skyrise_company-dedicated-norway') {
            if (!locationStr) return true;
            return /norway|norge/.test(locationStr);
        }
        if (tabId === 'skyrise_company-dedicated-netherlands') {
            if (!locationStr) return true;
            return /netherlands|holland/.test(locationStr);
        }
        return true;
    };

    // ==========================================
    // FILTER FUNCTIONALITY
    // ==========================================
    const applyFilters = () => {
        if (currentCityFilter === 'usa-all' && document.getElementById('skyrise_company-dedicated-usa')?.classList.contains('skyrise_company-dedicated-active')) {
            dedupeAndSortUSAPlans();
        }

        // Dedupe within non-USA tabs too (same product loaded from multiple group_ids).
        // Keyed by product-id + location-key when available, otherwise falls back to name+locationRaw.
        const nonUsaTabs = document.querySelectorAll('.skyrise_company-dedicated-tab-content[id^="skyrise_company-dedicated-"]:not(#skyrise_company-dedicated-usa)');
        for (const tab of nonUsaTabs) {
            const desktopContainer = tab.querySelector('.pricing-plans-desktop');
            const mobileContainer = tab.querySelector('.pricing-plans-mobile');
            if (!desktopContainer) continue;

            const desktopItems = Array.from(desktopContainer.querySelectorAll('.skyrise_company-plan-item'));
            const mobileItems = mobileContainer ? Array.from(mobileContainer.querySelectorAll('.skyrise_company-plan-item')) : [];
            if (desktopItems.length <= 1) continue;

            const seen = new Set();
            const keepDesktop = [];
            const keepMobile = [];
            for (let i = 0; i < desktopItems.length; i++) {
                const el = desktopItems[i];
                const pid = (el.dataset?.productId || '').toString();
                const locKey = (el.dataset?.locationKey || '').toString();
                const locRaw = (el.dataset?.locationRaw || '').toString();
                const name = (el.querySelector('.pricing-plan-cpu h2')?.textContent || '').toString();
                let key = '';
                if (pid || locKey) key = pid + '|' + locKey;
                else key = name + '|' + locRaw;
                if (seen.has(key)) continue;
                seen.add(key);
                keepDesktop.push(el);
                if (mobileItems[i]) keepMobile.push(mobileItems[i]);
            }

            // Remove extras first.
            desktopItems.forEach((el) => { if (!keepDesktop.includes(el)) el.remove(); });
            if (mobileContainer && mobileItems.length) {
                mobileItems.forEach((el) => { if (!keepMobile.includes(el)) el.remove(); });
            }

            // Then sort kept plans by visible price ascending (same behavior as USA "All").
            const byPrice = (a, b) => (parseFloat(a.dataset?.sortPrice) || 0) - (parseFloat(b.dataset?.sortPrice) || 0);
            keepDesktop.sort(byPrice);
            keepDesktop.forEach((node) => desktopContainer.appendChild(node));
            if (mobileContainer && keepMobile.length) {
                keepMobile.sort(byPrice);
                keepMobile.forEach((node) => mobileContainer.appendChild(node));
            }
        }

        const allPlanItems = document.querySelectorAll('.skyrise_company-plan-item');
        const usaPlanItems = document.querySelectorAll('#skyrise_company-dedicated-usa .skyrise_company-plan-itemc');
        
        for (const item of allPlanItems) {
            const matchesPlanFilter = currentPlanFilter === 'all' || item.classList.contains(currentPlanFilter);
            const tabContent = item.closest('[id^="skyrise_company-dedicated-"]');
            const tabId = tabContent?.id || '';
            const matchesTabLocation = planMatchesTabLocation(item, tabId);
            const isUSAItem = item.closest('#skyrise_company-dedicated-usa');
            if (!isUSAItem) togglePlanVisibility(item, matchesPlanFilter && matchesTabLocation);
        }
        
        for (const item of usaPlanItems) {
            const matchesPlanFilter = currentPlanFilter === 'all' || item.classList.contains(currentPlanFilter);
            let matchesCityFilter;
            if (currentCityFilter === 'usa-all') {
                matchesCityFilter = isUSAPlan(item);
            } else {
                matchesCityFilter = item.classList.contains(currentCityFilter);
            }
            const shouldShow = matchesPlanFilter && matchesCityFilter;
            togglePlanVisibility(item, shouldShow);
        }

        if (domCache.desktopContainer) {
            repositionMoreAffordableSection(domCache.desktopContainer);
        }
    };

    const togglePlanVisibility = (item, shouldShow) => {
        if (shouldShow) {
            item.classList.add('visible');
            item.classList.remove('js-hidden');
            const elementorParent = item.closest('.elementor-element');
            if (elementorParent) elementorParent.style.display = 'block';
        } else {
            item.classList.remove('visible');
            item.classList.add('js-hidden');
            // Do NOT hide elementor parent when no visible siblings - keeps header row visible for empty state
        }
    };

    const resetTagsFilter = () => {
        currentPlanFilter = 'all';
        const filterBtns = document.querySelectorAll('.skyrise_company-filter-btn');
        for (const btn of filterBtns) {
            btn.classList.toggle('active', btn.dataset.filter === 'all');
        }
        applyFilters();
    };

    const syncCityFilterButtons = () => {
        const cityBtns = document.querySelectorAll('.skyrise_company-city-filter-btn');
        for (const btn of cityBtns) {
            btn.classList.toggle('active', btn.dataset.cityFilter === currentCityFilter);
        }
    };

    const resetCityFilter = () => {
        currentCityFilter = 'usa-all';
        syncCityFilterButtons();
        updateCityHeading('usa-all', 'All');
        applyFilters();
    };

    const filterPlans = (filterValue) => {
        currentPlanFilter = filterValue;
        applyFilters();
    };

    const filterPlansByCity = (filterValue, buttonText) => {
        currentCityFilter = filterValue;

        if (history.pushState) {
            const citySlug = slugify(buttonText);
            if (citySlug) {
                const newState = { tab: 'usa', city: citySlug };
                history.pushState(newState, '', '#usa-' + citySlug);
            }
        }

        applyFilters();
    };

    // ==========================================
    // WHMCS PLANS INITIALIZATION
    // ==========================================
    const extract = (parent, selector, defaultValue = '') => {
        const el = parent.querySelector(selector);
        return el ? el.textContent.trim() : defaultValue;
    };

    const fillHeading = (wrapper, value, fallbackText = 'N/A') => {
        if (!wrapper) return;
        const heading = wrapper.querySelector("h2.elementor-heading-title");
        if (heading) heading.textContent = value || fallbackText;
    };

    const safeSetDisplay = (element, displayValue) => {
        if (element) element.style.display = displayValue;
    };

    const isOutOfStock = (planCard) => planCard.classList.contains('pricing-plan-out-of-stock');
    
    const locationImages = [
        { selector: ".pricing-plan-location-img-netherlands", selectorMobile: ".pricing-plan-location-img-netherlands-mobile", keywords: ["netherlands", "holland"] },
        { selector: ".pricing-plan-location-img-usa", selectorMobile: ".pricing-plan-location-img-usa-mobile", keywords: ["usa", "united states", "america", "utah"] },
        { selector: ".pricing-plan-location-img-uk", selectorMobile: ".pricing-plan-location-img-uk-mobile", keywords: ["united kingdom", "britain", "england"] },
        { selector: ".pricing-plan-location-img-hongkong", selectorMobile: ".pricing-plan-location-img-hongkong-mobile", keywords: ["hong kong", "hongkong"] },
        { selector: ".pricing-plan-location-img-norway", selectorMobile: ".pricing-plan-location-img-norway-mobile", keywords: ["norway", "norge"] },
        { selector: ".pricing-plan-location-img-switzerland", selectorMobile: ".pricing-plan-location-img-switzerland-mobile", keywords: ["switzerland", "swiss"] }
    ];

    const allTagSelectors = [
        '.skyrise_company-tag-memory',
        '.skyrise_company-tag-processor',
        '.skyrise_company-tag-big-storage',
        '.skyrise_company-tag-budget',
        '.skyrise_company-tag-10-gbps',
        '.skyrise_company-tag-gpu'
    ];

    const initializeWHMCSPlans = async (container, parentTab = null) => {
        const cards = container.querySelectorAll(".whmcs-plan-card");
        if (!cards.length) return;

        const activeTab = parentTab || document.querySelector('.skyrise_company-dedicated-tab-content.skyrise_company-dedicated-active');
        if (!activeTab) return;

        const setups = [
            { template: activeTab.querySelector(".pricing-plan-template-desktop"), container: activeTab.querySelector(".pricing-plans-desktop"), isMobile: false },
            { template: activeTab.querySelector(".pricing-plan-template-mobile"), container: activeTab.querySelector(".pricing-plans-mobile"), isMobile: true }
        ];

        const pauseForBrowser = () => new Promise(resolve => requestAnimationFrame(resolve));

        for (const { template, container: targetContainer, isMobile } of setups) {
            if (!template || !targetContainer) continue;
            template.style.display = "none";

            const availableCards = Array.from(cards).filter(card => !isOutOfStock(card));
            const CHUNK_SIZE = 15;
            
            for (let i = 0; i < availableCards.length; i += CHUNK_SIZE) {
                const chunk = availableCards.slice(i, i + CHUNK_SIZE);
                const fragment = document.createDocumentFragment();

                for (const card of chunk) {
                    const clone = template.cloneNode(true);
                    clone.style.display = "block";

                    const q = (sel) => clone.querySelector(sel + (isMobile ? "-mobile" : ""));

                    let pricingType = 'monthly';
                    const priceElement = card.querySelector('.whmcs-price-annually, .whmcs-price-monthly');
                    if (priceElement) {
                        pricingType = priceElement.classList.contains('whmcs-price-annually') ? 'annually' : 'monthly';
                    } else {
                        pricingType = extract(card, ".whmcs-pricing-type", "monthly");
                    }
                    clone.setAttribute('data-pricing-type', pricingType);

                    const cpuText = extract(card, ".whmcs-cpu", "").toLowerCase();
                    const intelImage = q(".pricing-plan-intel-img");
                    const ryzenImage = q(".pricing-plan-ryzen-img");
                    safeSetDisplay(intelImage, "none");
                    safeSetDisplay(ryzenImage, "none");
                    if (cpuText) {
                        if (cpuText.includes("intel") || cpuText.includes("xeon")) safeSetDisplay(intelImage, "block");
                        else if (cpuText.includes("ryzen") || cpuText.includes("amd")) safeSetDisplay(ryzenImage, "block");
                    }

                    const locationElement = card.querySelector('.whmcs-location');
                    const locationText = locationElement ? locationElement.textContent.trim() : '';
                    const displayLocation = capitalizeCountry(locationText) || 'Location not specified';
                    
                    for (const loc of locationImages) {
                        const sel = isMobile ? loc.selectorMobile : loc.selector;
                        safeSetDisplay(clone.querySelector(sel), "none");
                    }

                    if (locationText) {
                        const lowerLocation = locationText.toLowerCase();
                        for (const loc of locationImages) {
                            const sel = isMobile ? loc.selectorMobile : loc.selector;
                            const locationImg = clone.querySelector(sel);
                            if (locationImg && loc.keywords.some(keyword => lowerLocation.includes(keyword))) {
                                safeSetDisplay(locationImg, "block");
                            }
                        }
                    }

                    fillHeading(q(".pricing-plan-cpu"), extract(card, ".whmcs-cpu"));
                    fillHeading(q(".pricing-plan-cpu-score"), extract(card, ".whmcs-cpu-score"));
                    const speedRaw = extract(card, ".whmcs-speed", "");
                    fillHeading(q(".pricing-plan-speed"), speedRaw ? speedRaw.replace(/\s+Cores:\s+/, " Cores · ") : "");
                    fillHeading(q(".pricing-plan-ram"), extract(card, ".whmcs-ram"));
                    fillHeading(q(".pricing-plan-storage"), extract(card, ".whmcs-storage"));
                    
                    const bandwidthText = extract(card, ".whmcs-port");
                    fillHeading(q(".pricing-plan-bandwidth"), bandwidthText);

                    const priceText = formatPriceNoDecimals(extract(card, ".whmcs-price"));
                    const priceWrapper = q(".pricing-plan-price");
                    fillHeading(priceWrapper, priceText);
                    if (priceElement && priceWrapper) {
                        if (priceElement.classList.contains('whmcs-price-annually')) priceWrapper.classList.add('whmcs-price-annually');
                        else if (priceElement.classList.contains('whmcs-price-monthly')) priceWrapper.classList.add('whmcs-price-monthly');
                    }
                    
                    fillHeading(q(".pricing-plan-location"), displayLocation);

                    const deployWrapper = q(".pricing-plan-deploy-button");
                    const deploySource = card.querySelector(".whmcs-deploy-button");
                    if (deployWrapper && deploySource) {
                        const innerBtn = deployWrapper.querySelector("a.elementor-button");
                        if (innerBtn) innerBtn.href = deploySource.href;
                    }

                    let planClass = "skyrise_company-plan-item js-hidden";
                    const originalLocationText = locationElement ? locationElement.textContent.trim() : '';

                    // Prefer structured metadata for USA classification, with safe fallback to text.
                    const usaCityClassFromMeta = getUSALocationClass(card, locationElement);
                    if (usaCityClassFromMeta) {
                        planClass += ` ${usaCityClassFromMeta}`;
                    } else if (originalLocationText && originalLocationText.toLowerCase().includes('usa')) {
                        const usaCityClass = generateUSACityClass(originalLocationText);
                        if (usaCityClass) planClass += ` ${usaCityClass}`;
                    }
                    
                    const planTagElement = card.querySelector(".whmcs-plan-tag");
                    const planTagFromEl = planTagElement ? planTagElement.textContent.trim().toLowerCase() : '';
                    const planTagFromAttr = (card.dataset?.planTag || card.getAttribute?.('data-plan-tag') || '').toLowerCase();
                    const planTag = planTagFromEl || planTagFromAttr;

                    const storageText = extract(card, ".whmcs-storage", "");
                    const groupId = (card.dataset?.groupId || card.getAttribute?.('data-group-id') || '').toString();

                    const productName = (extract(card, ".whmcs-title") || '').toLowerCase();
                    const featureList = card.querySelector(".whmcs-feature-list");
                    const featureText = featureList ? featureList.textContent.trim().toLowerCase() : '';
                    const cardTextForGpu = (planTag + ' ' + productName + ' ' + cpuText + ' ' + featureText).toLowerCase();

                    for (const selector of allTagSelectors) safeSetDisplay(clone.querySelector(selector), 'none');

                    const isGpuPlan = (groupId, planTagText, fullText) => {
                        const gid = (groupId || '').toString().trim();
                        if (gid === '21') return true; // Group 21 = GPU/AI servers

                        const tag = (planTagText || '').toString().toLowerCase();
                        // Only treat explicit GPU/AI wording as GPU. Avoid matching generic "AI".
                        if (/\bgpu\b/.test(tag) || /gpu\s*\/\s*ai/.test(tag) || /\bai\s*server\b/.test(tag)) return true;

                        const text = (fullText || '').toString().toLowerCase();
                        // Many descriptions may include a "GPU" line even when GPU is "none/no".
                        const gpuNegated =
                            /\bgpu\s*:\s*(?:none|no|n\/a|0)\b/.test(text) ||
                            /\b(?:no|none|without)\s+(?:dedicated\s+)?gpu\b/.test(text) ||
                            /\b0\s*x\s*gpu\b/.test(text);
                        if (gpuNegated) return false;

                        // Positive detection from product name/specs.
                        return /\b(gpu|nvidia|a100|a6000|rtx\s*\d+)\b/.test(text) || /\bai\s*server\b/.test(text);
                    };

                    let quickFilterFromTag = false;
                    if (planTag) {
                        if (planTag.includes("powerful processor") || planTag.includes("performance")) {
                            planClass += " skyrise_company-processor";
                            safeSetDisplay(clone.querySelector('.skyrise_company-tag-processor'), 'block');
                            quickFilterFromTag = true;
                        } else if (planTag.includes("memory optimized") || planTag.includes("memory")) {
                            planClass += " skyrise_company-memory";
                            safeSetDisplay(clone.querySelector('.skyrise_company-tag-memory'), 'block');
                            quickFilterFromTag = true;
                        } else if (planTag.includes("big storage") || planTag.includes("high capacity") || planTag.includes("storage")) {
                            planClass += " skyrise_company-big-storage";
                            safeSetDisplay(clone.querySelector('.skyrise_company-tag-big-storage'), 'block');
                            quickFilterFromTag = true;
                        } else if (planTag.includes("budget")) {
                            planClass += " skyrise_company-budget";
                            safeSetDisplay(clone.querySelector('.skyrise_company-tag-budget'), 'block');
                            quickFilterFromTag = true;
                        }
                    }
                    // Fallback: Big Storage from storage specs (e.g. "400 GB SSD + 6 & 18 TB HDDs") or group 19 (usa_high_capacity)
                    if (!quickFilterFromTag && !planClass.includes('skyrise_company-big-storage')) {
                        if (isBigStorageFromSpecs(storageText) || groupId === '19') {
                            planClass += " skyrise_company-big-storage";
                            safeSetDisplay(clone.querySelector('.skyrise_company-tag-big-storage'), 'block');
                        }
                    }
                    // GPU detection: Group 21, explicit GPU/AI tag, or positive GPU keywords (excluding "no gpu/none").
                    if (!planClass.includes('skyrise_company-gpu') && isGpuPlan(groupId, planTag, cardTextForGpu)) {
                        planClass += ' skyrise_company-gpu';
                        safeSetDisplay(clone.querySelector('.skyrise_company-tag-gpu'), 'block');
                    }

                    if (isHighBandwidth(bandwidthText)) {
                        planClass += " skyrise_company-10-gbps";
                        safeSetDisplay(clone.querySelector('.skyrise_company-tag-10-gbps'), 'block');
                    }

                    if (isMobile) {
                        const tagsRow = clone.querySelector('.skyrise_company-tags-row-mobile');
                        if (tagsRow) {
                            const tagEls = tagsRow.querySelectorAll('[class^="skyrise_company-tag-"]');
                            const visibleTags = Array.from(tagEls).filter(t => t.style.display === 'block');
                            tagsRow.classList.remove('tags-single', 'tags-single-budget', 'tags-single-memory', 'tags-single-processor', 'tags-single-big-storage', 'tags-single-10-gbps', 'tags-single-gpu');
                            if (visibleTags.length === 1) {
                                tagsRow.classList.add('tags-single');
                                const m = visibleTags[0].className.match(/skyrise_company-tag-([\w-]+)/);
                                if (m) tagsRow.classList.add('tags-single-' + m[1]);
                            }
                        }
                    }

                    const newClasses = planClass.split(" ");
                    newClasses.forEach(cls => {
                        if (!clone.classList.contains(cls)) clone.classList.add(cls);
                    });

                    // Data attributes for deduplication, price sorting, and location filtering
                    const productId = card.dataset?.productId || (deploySource && deploySource.href && (() => {
                        const m = deploySource.href.match(/[?&]pid=(\d+)/);
                        return m ? m[1] : '';
                    })()) || '';
                    const locationKey = (card.dataset?.locationKey || card.dataset?.city || originalLocationText || '').toString().trim();
                    const country = (card.dataset?.country || '').toString().trim();
                    const locationRaw = (card.dataset?.locationRaw || originalLocationText || '').toString().trim();
                    const sortPrice = parsePriceNumber(priceText);
                    if (productId) clone.setAttribute('data-product-id', productId);
                    if (locationKey) clone.setAttribute('data-location-key', locationKey);
                    if (country) clone.setAttribute('data-country', country);
                    if (locationRaw) clone.setAttribute('data-location-raw', locationRaw);
                    clone.setAttribute('data-sort-price', String(sortPrice));

                    fragment.appendChild(clone);
                }
                targetContainer.appendChild(fragment);
                await pauseForBrowser();
            }
            
            if (targetContainer) {
                formatPrices(targetContainer);
            }
        }
    };

    // ==========================================
    // TAB FUNCTIONALITY (CORE)
    // ==========================================
    const skyriseDedicatedContents = document.querySelectorAll('.skyrise_company-dedicated-tab-content');
    
    const activateDedicatedTab = (tabElement, updateHash = true) => {
        const allTabs = document.querySelectorAll('.skyrise_company-dedicated-tab');
        const tabId = tabElement.getAttribute('data-tab');
        const tabText = tabElement.textContent.trim(); 

        for (const tab of allTabs) tab.classList.remove('skyrise_company-dedicated-active');
        for (const tab of document.querySelectorAll(`.skyrise_company-dedicated-tab[data-tab="${tabId}"]`)) {
            tab.classList.add('skyrise_company-dedicated-active');
        }
        for (const content of skyriseDedicatedContents) content.classList.remove('skyrise_company-dedicated-active');

        const targetContent = document.getElementById(tabId);
        if (targetContent) {
            targetContent.classList.add('skyrise_company-dedicated-active');
            targetContent.classList.add('skyrise_company-plans-loading');
            domCache.init();
            loadAllContainersInTab(targetContent);
            scheduleDedicatedPrefetch();
            if (targetContent.querySelector('.skyrise_company-plan-item')) {
                targetContent.classList.remove('skyrise_company-plans-loading');
            }
        }

        if (updateHash && history.pushState) {
            const hash = slugify(tabText);
            const newState = { tab: hash };
            history.pushState(newState, '', '#' + hash);
        }

        resetCityFilter();
        resetTagsFilter();
    };

    const initSkyriseTabs = (skipInitialActivation = false) => {
        // Bind tab activation only to real location tabs (exclude "Tap to show more").
        for (const tab of document.querySelectorAll('.skyrise_company-dedicated-tab[data-tab]')) {
            tab.addEventListener('click', () => activateDedicatedTab(tab, true), { passive: true });
        }

        if (!skipInitialActivation) {
            const activeTab = document.querySelector('.skyrise_company-dedicated-tab[data-tab].skyrise_company-dedicated-active');
            if (activeTab) activateDedicatedTab(activeTab, false);
            else {
                const firstTab = document.querySelector('.skyrise_company-dedicated-tab[data-tab]');
                if (firstTab) activateDedicatedTab(firstTab, false);
            }
        }

        const showMoreBtn = document.getElementById('skyrise_company-dedicated-showMore');
        const tabsNav = document.querySelector('.skyrise_company-dedicated-tabs-nav');
        const locationTabs = tabsNav ? Array.from(tabsNav.querySelectorAll('.skyrise_company-dedicated-tab:not(.skyrise_company-dedicated-show-more)')) : [];
        const VISIBLE_BY_DEFAULT = 4;
        let expanded = false;

        const updateLocationTabsVisibility = () => {
            if (!tabsNav || !showMoreBtn || locationTabs.length <= VISIBLE_BY_DEFAULT) return;
            const overflowTabs = locationTabs.slice(VISIBLE_BY_DEFAULT);
            const isMobile = window.matchMedia('(max-width: 1000px)').matches;

            // Desktop: always show all tabs and hide the toggle (prevents stuck state after resize).
            if (!isMobile) {
                expanded = false;
                overflowTabs.forEach(t => { t.classList.remove('skyrise_company-dedicated-hidden-tab'); t.style.display = ''; });
                showMoreBtn.style.display = 'none';
                showMoreBtn.innerHTML = 'Tap to show more <svg class="skyrise_company-dedicated-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
                showMoreBtn.setAttribute('aria-expanded', 'false');
                return;
            }

            // Mobile: hide overflow unless expanded, show the toggle.
            overflowTabs.forEach(t => {
                t.classList.toggle('skyrise_company-dedicated-hidden-tab', !expanded);
                t.style.display = expanded ? 'flex' : 'none';
            });
            showMoreBtn.style.display = '';
        };

        if (showMoreBtn && locationTabs.length > VISIBLE_BY_DEFAULT) {
            const runUpdate = () => { requestAnimationFrame(() => updateLocationTabsVisibility()); };
            runUpdate();
            setTimeout(runUpdate, 100);
            window.addEventListener('resize', runUpdate);
            showMoreBtn.addEventListener('click', function () {
                const overflowTabs = locationTabs.slice(VISIBLE_BY_DEFAULT);
                expanded = !expanded;
                overflowTabs.forEach(tab => {
                    tab.classList.toggle('skyrise_company-dedicated-hidden-tab', !expanded);
                    tab.style.display = expanded ? 'flex' : 'none';
                });
                this.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                this.innerHTML = expanded
                    ? 'Tap to show less <svg class="skyrise_company-dedicated-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"></path></svg>'
                    : 'Tap to show more <svg class="skyrise_company-dedicated-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
            }, { passive: true });
        }
    };

    // ==========================================
    // FILTER BUTTON INITIALIZATION
    // ==========================================
    const ensureAllCityFilterButton = () => {
        const cityButtons = document.querySelectorAll('.skyrise_company-city-filter-btn');
        if (!cityButtons.length) return;

        const processedParents = new Set();

        for (const btn of cityButtons) {
            const parent = btn.parentElement;
            if (!parent || processedParents.has(parent)) continue;
            processedParents.add(parent);

            const existingAllButton = parent.querySelector('.skyrise_company-city-filter-btn[data-city-filter="usa-all"]');
            if (existingAllButton) continue;

            const firstCityBtn = parent.querySelector('.skyrise_company-city-filter-btn');
            if (!firstCityBtn) continue;

            const allBtn = firstCityBtn.cloneNode(true);
            allBtn.textContent = 'All';
            allBtn.setAttribute('data-city-filter', 'usa-all');
            allBtn.classList.remove('active');

            parent.insertBefore(allBtn, firstCityBtn);
        }
    };

    const initFilterButtons = () => {
        ensureAllCityFilterButton();
        for (const button of document.querySelectorAll('.skyrise_company-filter-btn')) {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const filter = button.dataset.filter;
                // Ignore helper buttons like "Tap to show more" that don't carry a filter key.
                if (!filter) return;
                for (const btn of document.querySelectorAll('.skyrise_company-filter-btn')) btn.classList.remove('active');
                button.classList.add('active');
                filterPlans(filter);
            });
        }

        for (const button of document.querySelectorAll('.skyrise_company-city-filter-btn')) {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const filter = button.dataset.cityFilter;
                const buttonText = button.textContent.trim();
                
                for (const btn of document.querySelectorAll('.skyrise_company-city-filter-btn')) btn.classList.remove('active');
                button.classList.add('active');

                updateCityHeading(filter, buttonText);
                filterPlansByCity(filter, buttonText);
            });
        }

        const filterShowMoreBtn = document.getElementById('skyrise_company-filter-showMore');
        const filterHiddenTabs = document.querySelectorAll('.filter-hidden-tab');
        let filterExpanded = false;

        if (filterShowMoreBtn) {
            const quickFiltersWrap = filterShowMoreBtn.closest('.skyrise_company-dedicated-filter-col')?.querySelector('.skyrise_company-dedicated-quick-filters');

            // Only show/expand quick filters on mobile/tablet widths.
            const updateQuickFilterVisibility = () => {
                const isMobile = window.matchMedia('(max-width: 1000px)').matches;
                if (!filterHiddenTabs.length) {
                    filterShowMoreBtn.style.display = 'none';
                    return;
                }
                if (!isMobile) {
                    // Desktop: always show all filters, hide the toggle.
                    if (quickFiltersWrap) quickFiltersWrap.classList.remove('is-expanded');
                    filterShowMoreBtn.style.display = 'none';
                    filterExpanded = false;
                    filterShowMoreBtn.setAttribute('aria-expanded', 'false');
                    filterShowMoreBtn.innerHTML = 'Tap to show more <svg class="skyrise_company-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
                    return;
                }
                // Mobile: keep extras hidden unless expanded, show the toggle.
                if (quickFiltersWrap) quickFiltersWrap.classList.toggle('is-expanded', filterExpanded);
                filterShowMoreBtn.style.display = 'inline-flex';
            };

            updateQuickFilterVisibility();
            window.addEventListener('resize', updateQuickFilterVisibility);

            filterShowMoreBtn.addEventListener('click', function () {
                filterExpanded = !filterExpanded;
                filterShowMoreBtn.setAttribute('aria-expanded', filterExpanded ? 'true' : 'false');
                this.innerHTML = filterExpanded 
                    ? 'Tap to show less <svg class="skyrise_company-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"></path></svg>' 
                    : 'Tap to show more <svg class="skyrise_company-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
                updateQuickFilterVisibility();
            }, { passive: true });
        }

        const cityFilterShowMoreBtn = document.getElementById('skyrise_company-city-filter-showMore');
        const cityFilterHiddenTabs = document.querySelectorAll('.city-filter-hidden-tab');
        let cityFilterExpanded = false;

        if (cityFilterShowMoreBtn) {
            cityFilterShowMoreBtn.addEventListener('click', function () {
                for (const tab of cityFilterHiddenTabs) {
                    tab.classList.toggle('city-filter-hidden-tab');
                    tab.style.display = cityFilterExpanded ? 'none' : 'flex';
                }
                cityFilterExpanded = !cityFilterExpanded;
                this.innerHTML = cityFilterExpanded 
                    ? 'Tap to show less <svg class="skyrise_company-city-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"></path></svg>' 
                    : 'Tap to show more <svg class="skyrise_company-city-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
            }, { passive: true });
        }
    };

    // ==========================================
    // HASH NAVIGATION (TEXT-BASED)
    // ==========================================
    const parseHash = () => {
        const hash = window.location.hash.slice(1);
        if (!hash) return null;
        
        if (hash.startsWith('usa-') && hash !== 'usa') {
            return {
                location: 'usa',
                city: hash.replace('usa-', '')
            };
        }
        
        return { location: hash, city: null };
    };

    const getTabIdFromHash = (locationHash) => {
        if (!locationHash) return null;
        const normalizedHash = locationHash.toLowerCase();
        
        const tabs = document.querySelectorAll('.skyrise_company-dedicated-tab');
        for (const tab of tabs) {
            const tabSlug = slugify(tab.textContent);
            if (tabSlug === normalizedHash) {
                return tab.getAttribute('data-tab');
            }
        }
        return null;
    };

    const getCityFilterFromHash = (cityHash) => {
        if (!cityHash) return null;
        const normalizedHash = cityHash.toLowerCase();
        
        const cityButtons = document.querySelectorAll('.skyrise_company-city-filter-btn');
        for (const btn of cityButtons) {
            const btnSlug = slugify(btn.textContent);
            if (btnSlug === normalizedHash) {
                return btn.getAttribute('data-city-filter');
            }
        }
        return null;
    };

    const handleHashNavigation = () => {
        const hashData = parseHash();
        if (!hashData) return false;
        
        const { location, city } = hashData;
        
        if (location) {
            const tabId = getTabIdFromHash(location);
            
            if (tabId) {
                const tab = document.querySelector(`.skyrise_company-dedicated-tab[data-tab="${tabId}"]`);
                if (tab) {
                    activateDedicatedTab(tab, false);
                    
                    if (city && location === 'usa') {
                        const cityFilterValue = getCityFilterFromHash(city);
                        
                        if (cityFilterValue) {
                            setTimeout(() => {
                                currentCityFilter = cityFilterValue;
                                syncCityFilterButtons();
                                const cityBtn = document.querySelector(`.skyrise_company-city-filter-btn[data-city-filter="${cityFilterValue}"]`);
                                const label = cityBtn ? cityBtn.textContent.trim() : 'All';
                                updateCityHeading(cityFilterValue, label);
                                applyFilters();
                            }, 200);
                        }
                    }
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

    // ==========================================
    // GLOBAL FUNCTIONS
    // ==========================================
    window.repositionMoreAffordableSection = (containerId = 'pricing-plans-desktop') => {
        const container = document.getElementById(containerId);
        if (container) repositionMoreAffordableSection(container);
    };
    window.resetCityFilterOnTabChange = resetCityFilter;
    window.resetTagsFilterOnTabChange = resetTagsFilter;

    // ==========================================
    // INITIALIZATION
    // ==========================================
    const initAll = () => {
        domCache.init();
        formatPrices();
        injectPlanTransitionStyles();

        // Initialize filters (including injecting the \"All\" city button) before we try to
        // interpret any hash navigation, so hash-based city selection like #usa-all works.
        initFilterButtons();

        // If there is a meaningful hash (deep link), honor it.
        let hashHandled = false;
        const rawHash = window.location.hash ? window.location.hash.trim() : '';
        if (rawHash && rawHash !== '#' && rawHash.length > 1) {
            const normalized = rawHash.toLowerCase();
            // Treat `#usa-all` as our default state, not a special deep link.
            if (normalized !== '#usa-all') {
                hashHandled = handleHashNavigation();
            }
        }

        initSkyriseTabs(hashHandled);

        // Default first load (no deep link): force USA tab, then let resetCityFilter()
        // set currentCityFilter and button state consistently.
        if (!hashHandled) {
            const usaTab = document.querySelector('.skyrise_company-dedicated-tab[data-tab="skyrise_company-dedicated-usa"]');
            if (usaTab) {
                activateDedicatedTab(usaTab, false);
            } else {
                resetCityFilter();
            }
        }

        applyFilters();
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