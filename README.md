# Home Project Calculators & Remodel Tools – InstaBids (WordPress Plugin)

Open-source, GPL-2.0-or-later WordPress plugin to embed **104 interactive home project calculators and homeowner reference tools** on any WordPress page or post via a native **Gutenberg block** or **shortcode** — using zero-cookie sandboxed iframes, zero API keys, and optional attribution (`credit="off"` by default).

## Install on Any WordPress Site (Today)

1. Download **`instabids-home-calculators.zip`** from the [latest GitHub Release (`v1.0.0`)](https://github.com/instabids/wordpress-home-calculators/releases/latest).
2. In your WordPress admin, open **Plugins -> Add New Plugin -> Upload Plugin**.
3. Upload `instabids-home-calculators.zip`, click **Install Now**, and click **Activate Plugin**.

*(Official WordPress.org Plugin Directory submission is pending account review; this release ZIP is identical to the WordPress.org submission package and passes all 575 PHP + 1,946 Node checks.)*

## Usage

### Gutenberg Block
Search for **InstaBids Home Calculator** in the Block Inserter, pick any of the 104 tools across 9 trades, and adjust max width or optional credit toggle (`off` by default).

### Shortcode
```text
[instabids_calculator slug="paint"]
[instabids_calculator slug="btu-hvac-sizing" max_width="720" credit="off"]
[instabids_calculator slug="roof-replacement-cost"]
```

## Privacy & Security
- **Zero cookies, zero tracking scripts, zero remote `<script>` injection:** Renders a direct lazy-loaded sandboxed `<iframe>` pointing to `https://instabids.ai/us/embed/...` plus a local `view.js` height listener validating both message origin and `contentWindow`.
- **Zero API keys or paid tiers:** Open-source public utility under `GPL-2.0-or-later`.
- **No external account required:** Works out of the box on WordPress `6.0+` (tested up to `7.2`) and PHP `7.4+`.

## Related Open-Source Packages
- **JavaScript / React / MCP CLI SDK (`MIT`):** [github.com/instabids/home-calculators](https://github.com/instabids/home-calculators) · `@instabids/home-calculators` on npm
- **Full Calculator Directory & Open Data (`CC BY 4.0`):** [instabids.ai/us/calculators](https://instabids.ai/us/calculators) · [instabids.ai/us/data](https://instabids.ai/us/data)

## License
[GPL-2.0-or-later](./LICENSE) · Maintained by [InstaBids](https://instabids.ai) (`support@instabids.ai`).
