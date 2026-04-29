## WHMCS Plans Integration – Current Architecture

### Class responsibilities

- **`Whmcs_Api_Client`**
  - Encapsulates the WHMCS `GetProducts` HTTP request.
  - Reads `api_url`, `api_identifier`, `api_secret` from `whmcs_plans_settings`.
  - Returns decoded API data or a `WP_Error`; does not handle caching or output.

- **`Whmcs_Product_Cache`**
  - Manages **API-level** transients only.
  - Primary key: `whmcs_api_v5_{md5(serialize($atts))}`.
  - Backup key: `{primary}_backup`, stored via `whmcs_set_transient_no_autoload` with `WEEK_IN_SECONDS`.
  - Does not yet manage parsing/normalization cache.

- **`Whmcs_Product_Normalizer`**
  - Converts raw WHMCS product arrays into a conservative structured shape:
    - `id`, `group_id`, `name`, `description_html`, `pricing`, `stock`, `raw_product`, `request`.
  - Keeps full `raw_product` for backward compatibility.

- **`Whmcs_Html_Renderer`**
  - Accepts normalized products.
  - Uses `raw_product` when available to stay compatible with existing parsing.
  - For each product:
    - Builds/reuses the parsing cache (`whmcs_parsed_v5_{pid}_{md5(description)}`).
    - Calls `whmcs_parse_product_description()` then `whmcs_inject_live_data()`.
  - Adds non-breaking `data-*` attributes on `.whmcs-plan-card` (e.g. `data-group-id`, `data-stock-status`).

### AJAX flow

AJAX action: **`load_whmcs_plans`** → `whmcs_ajax_get_products()`:

1. **Nonce verification**
   - Uses `check_ajax_referer('whmcs_load_plans', 'security')` and validates `$_POST['security']`.
2. **Build request args**
   - `whmcs_build_request_atts()` reads and sanitizes `group_id`, `product_id`, `module`, `stock`.
3. **Validate API config**
   - `whmcs_has_valid_api_config()` checks `api_url`, `api_identifier`, `api_secret` in `whmcs_plans_settings`.
4. **Fetch API data**
   - `whmcs_get_api_data_for_request()`:
     - Attempts API cache via `Whmcs_Product_Cache::get_api_data()`.
     - On miss, calls `Whmcs_Api_Client::get_products()`.
     - On connection/HTTP/JSON/API errors, falls back to backup cache when possible or outputs error HTML and exits.
5. **Filter products**
   - `whmcs_filter_products_for_request()`:
     - Drops products with empty descriptions.
     - Applies a global stock rule: if `stockcontrol` is enabled and `stocklevel <= 0`, the product is excluded.
6. **Normalize**
   - `Whmcs_Product_Normalizer::normalize_products()` builds normalized product arrays (plus `raw_product`).
7. **Render**
   - `Whmcs_Html_Renderer::render_cards()` generates `.whmcs-plan-card` HTML from normalized + raw products.
8. **Response**
   - Echoes final HTML and `wp_die()`.

Shortcode **`[whmcs_plans_html]`** still returns only the loading placeholder and container; all rendering happens via the AJAX flow.

### Cache flow

- **API cache**
  - Key: `whmcs_api_v5_{md5(serialize($atts))}` with lifetime `WHMCS_API_CACHE`.
  - Backup: `{key}_backup` via `whmcs_set_transient_no_autoload(..., WEEK_IN_SECONDS)`.
  - Accessed exclusively through `Whmcs_Product_Cache`.

- **Parsing cache**
  - Key: `whmcs_parsed_v5_{pid}_{md5(description)}`.
  - Lifetime: `WHMCS_PARSING_CACHE`.
  - Managed inside `whmcs_parse_product_description()` / `Whmcs_Html_Renderer::render_cards()` using `whmcs_set_transient_no_autoload`.
  - Not yet wrapped in a dedicated cache class.

### Normalization purpose

- Provide a **stable, structured view** of WHMCS products for future features.
- Preserve raw data:
  - `raw_product` holds the original WHMCS product array.
  - `request` holds the original request attributes.
- Expose only safe, minimal fields for now (IDs, names, descriptions, pricing snapshot, stock info).
- Current rendering still uses `raw_product`, so normalization is additive and non-breaking.

### Renderer compatibility strategy

- The renderer continues to:
  - Use the existing parsing function (`whmcs_parse_product_description`) to build the inner HTML.
  - Use `whmcs_inject_live_data` to insert price and order URL.
  - Respect the same parsing cache keys and TTLs.
- Additional metadata is attached only via new `data-*` attributes on `.whmcs-plan-card`, keeping children and layout unchanged.
- No JS code has been updated to depend on the new attributes yet.

### Legacy theme scraper

- The theme-level WHMCS scraper (`hello-elementor/whmcs-scraper.php`) and its file-based cache (`class-whmcs-cache.php`) **still exist and were not modified** in this refactor.
- They continue to provide:
  - `[whmcs_cached_products]` and a theme-defined `[whmcs_plans_html]` shortcode.
  - HTML-scraping-based integration separate from the plugin’s API-based flow.

### Stock handling rule

- Products are filtered in `whmcs_filter_products_for_request()` **before** rendering:
  - Any product with an empty `description` is dropped.
  - If `stockcontrol` is enabled (`true`) and `stocklevel` is `<= 0`, the product is treated as **out of stock** and excluded from the response.
- This rule applies uniformly to all API-driven pages (Dedicated and VPS) to avoid showing plans that appear orderable but are actually out of stock in WHMCS.

### Adding a new location (developer notes)

To register a new location in the centralized model:

1. **Edit** `includes/class-whmcs-location-registry.php`.
2. **Add a new entry** to `Whmcs_Location_Registry::$locations`:
   - `key`: stable identifier, e.g. `usa_san_francisco`.
   - `country`: human-readable country name, e.g. `USA`.
   - `state`: optional state/region, e.g. `California`.
   - `city`: optional city, e.g. `San Francisco`.
   - `flag`: short flag key matching your UI assets, e.g. `usa`, `uk`, `hongkong`.
   - `group_ids`: array of WHMCS identifiers that should map to this location, e.g. `['dedicated_san_francisco']`.
   - `page_types`: array of page types where this location is relevant, e.g. `['dedicated']`, `['vps']`, or both.
3. Ensure the WHMCS products for this location use one of the configured `group_ids` so normalization can match them safely.
4. (Optional) If you expose this location in the UI (new tab/button), wire the front-end to use the same key/label convention as existing locations.

