# How to Use [whmcs_dedicated_tabs]

The shortcode **`[whmcs_dedicated_tabs]`** shows dedicated server location tabs (countries) and their plans. Tabs are **dynamic**: they come from **Settings → WHMCS Plans → Location Management**. Add or edit locations there with **Page type = Dedicated** and save; they will appear on the page automatically.

---

## 1. Set up locations (one-time)

1. In WordPress admin go to **Settings → WHMCS Plans**.
2. Open the **Location Management** section.
3. For each country you want on the dedicated page:
   - **Key:** e.g. `vietnam`, `usa_chicago` (lowercase, no spaces).
   - **Country:** Display name (e.g. Vietnam).
   - **Flag:** Filename of the flag image in your uploads path (e.g. `vietnam` or `image-2`).
   - **group_ids:** Your WHMCS product group for that location (e.g. `dedicated_vietnam`). Leave empty to use the automatic fallback `dedicated_<key>`.
   - **Page types:** Check **Dedicated** (and VPS if you want it on the VPS page too).
4. Click **Save Changes**.

---

## 2. Add the shortcode to your page

### Option A – Elementor (recommended)

1. Edit your **dedicated servers** page with Elementor.
2. Drag the **Shortcode** widget (or search for **WHMCS Dedicated Tabs**) to where you want the tabs.
3. **If using Shortcode widget:** put exactly `[whmcs_dedicated_tabs]` in the shortcode field.
4. **If using WHMCS Dedicated Tabs widget:** no shortcode needed; the widget does the same thing.
5. Update the page.

### Option B – Classic editor or block editor

1. Edit the dedicated servers page.
2. Add a **Shortcode** block (or Classic block) and type: `[whmcs_dedicated_tabs]`
3. Update the page.

---

## 3. Page slug (required for scripts)

The dedicated tabs need the correct page slug so scripts and styles load:

1. Go to **Settings → WHMCS Plans**.
2. In **Dedicated Servers Page Slug**, enter the **slug** of the page where you added the shortcode (e.g. if the URL is `yoursite.com/dedicated-servers`, the slug is `dedicated-servers`).
3. Save.

---

## Summary

| Step | Action |
|------|--------|
| 1 | Add locations in **Settings → WHMCS Plans → Location Management** with **Dedicated** checked. |
| 2 | On your dedicated page, add `[whmcs_dedicated_tabs]` (shortcode or **WHMCS Dedicated Tabs** widget in Elementor). |
| 3 | Set **Dedicated Servers Page Slug** in WHMCS Plans settings to match that page’s slug. |

After that, new countries you add in Location Management (with Dedicated checked) will appear on the dedicated page without changing the page content.
