=== Home Project Calculators & Remodel Tools – InstaBids ===
Contributors: instabids
Tags: calculator, home improvement, remodel, hvac, roofing
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed 104 interactive home project calculators and homeowner reference tools via Gutenberg block or shortcode in sandboxed iframes. No API key needed.

== Description ==

Home Project Calculators & Remodel Tools – InstaBids lets publishers, bloggers, and home-service educators embed interactive residential project calculators and state reference tools directly inside WordPress posts and pages.

Built as a standalone public utility:

* **104 live embeddable tools across 9 clean trades** (97 interactive home calculators plus 7 homeowner law and reference tools) bundled in a local searchable catalog covering Roofing, HVAC & Energy, Concrete & Masonry, Paint & Finishes, Flooring & Tile, Electrical & Solar, Plumbing & Water, Outdoor/Decks/Fences, and Homeowner Laws.
* **Gutenberg Block and Shortcode**: Insert the **Home Project Calculator (InstaBids)** block from the WordPress block inserter (with opt-in live editor preview and reference-source metadata in the sidebar), or use the `[instabids_calculator]` shortcode anywhere shortcodes are supported.
* **No account or API key required**: Install, pick a calculator, and publish.
* **Direct sandboxed iframe + local resize script**: Every tool renders inside a lazy-loaded, sandboxed `<iframe>` (`allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads`) with zero remote JavaScript executed in the WordPress host DOM, zero cookies, and a tiny local `view.js` height-resize listener that works behind strict Content Security Policies.
* **Opt-in brand credit only**: Credit attribution is off by default (`credit="off"`). Site owners who choose to display credit can enable `credit="on"` to show a plain `Tool by InstaBids` link with `rel="nofollow noopener"`.
* **Open dataset catalog**: The full 165-calculator public index is also published as an open CSV file at `https://instabids.ai/us/calculators/data.csv` under CC BY 4.0.

= Shortcode Usage =

Basic embed (credit off by default):

`[instabids_calculator slug="paint"]`

Custom maximum width (320px to 1200px):

`[instabids_calculator slug="roof-squares" max_width="800" credit="off"]`

Optional brand credit enabled explicitly by the site owner:

`[instabids_calculator slug="concrete" credit="on"]`

= All 104 Included Interactive Tools by Trade =

**Roofing (16 tools)**
* `fiber-cement-siding` — Fiber Cement Siding
* `flat-roof` — Flat & Low-Slope Roof
* `garage-door-sizing` — Garage Door Sizing & Clearance
* `gutter-downspout` — Gutter & Downspout
* `gutter-guards` — Gutter Guards
* `metal-roof` — Metal Roof Panels & Trim
* `roof-coating` — Roof Coating
* `roof-pitch` — Roof Pitch & Rafter
* `roof-replacement-cost` — Roof Replacement Cost
* `roof-square-footage` — Roof Square Footage
* `roof-squares` — Roof Squares
* `siding-materials` — Siding Materials
* `soffit-fascia` — Soffit & Fascia
* `stucco` — Stucco & Lath
* `tile-roof` — Tile Roof
* `vinyl-siding` — Vinyl Siding

**HVAC & Energy (12 tools)**
* `ac-tonnage` — AC Tonnage & Mini-Split
* `attic-insulation-sizing` — Attic Insulation Sizing
* `basement-waterproofing` — Basement Waterproofing
* `bathroom-exhaust-fan` — Bathroom Exhaust Fan
* `btu-hvac-sizing` — BTU / HVAC Sizing
* `crawl-space-encapsulation` — Crawl Space Encapsulation
* `dehumidifier-sizing` — Dehumidifier Sizing
* `furnace-sizing` — Furnace BTU & AFUE Sizing
* `geothermal-loop-sizing` — Geothermal Loop Sizing
* `heat-pump-sizing` — Heat Pump & Aux Strip Sizing
* `radiant-floor-heating` — Radiant Floor Heating
* `spray-foam-insulation` — Spray Foam Insulation

**Concrete & Masonry (17 tools)**
* `asphalt` — Asphalt Driveway Tonnage Calculator
* `brick-block` — Brick, CMU Block & Mortar Calculator
* `concrete` — Concrete
* `concrete-driveway-replacement` — Concrete Driveway
* `concrete-sealer` — Concrete Sealer
* `concrete-walkway` — Concrete Walkway
* `cubic-yard` — Cubic Yard
* `driveway-sealcoating` — Driveway Sealcoating
* `epoxy-garage-floor` — Epoxy Garage Floor
* `gravel` — Gravel, Sand & Topsoil
* `paver-patio` — Paver Patio
* `pool-deck-resurfacing-materials` — Pool Deck Resurfacing
* `rebar` — Rebar Grid & Footing Steel
* `retaining-wall` — Retaining Wall
* `sonotube-concrete` — Sonotube & Concrete Piers
* `stamped-concrete` — Stamped Concrete
* `tuckpointing-mortar` — Tuckpointing Mortar

**Paint & Finishes (12 tools)**
* `cabinet-paint` — Cabinet Paint
* `caulk-and-sealant` — Caulk & Sealant
* `crown-molding-trim` — Crown Molding & Trim
* `deck-stain` — Deck Stain
* `drywall` — Drywall
* `exterior-paint` — Exterior House Paint
* `fence-stain` — Fence Stain
* `kitchen-cabinets` — Kitchen Cabinets
* `paint` — Paint
* `square-footage` — Square Footage
* `stud-framing` — Wall Studs & Framing
* `wallpaper` — Wallpaper Roll & Pattern Repeat Calculator

**Flooring & Tile (11 tools)**
* `backsplash-tile` — Backsplash Tile
* `bathroom-remodel-cost` — Bathroom Remodel Cost
* `carpet` — Carpet & Broadloom Roll
* `countertop-square-footage` — Countertop Square Footage
* `flooring-materials` — Flooring & Carpet Rolls
* `hardwood-flooring` — Hardwood Flooring
* `hardwood-refinishing` — Hardwood Refinishing
* `kitchen-countertop` — Kitchen Countertop & Backsplash
* `laminate-flooring` — Laminate Flooring
* `shower-tile` — Shower Tile
* `tile-grout-mortar` — Tile, Mortar & Grout

**Electrical & Solar (9 tools)**
* `ceiling-fan-sizing` — Ceiling Fan Sizing
* `electrical-panel-load` — Electrical Panel Load
* `ev-charger-sizing` — EV Charger Size
* `generator-sizing` — Generator Sizing
* `home-ethernet-cat6-cable-sizing` — Home Ethernet Cat6 Wiring
* `landscape-lighting` — Landscape Lighting
* `recessed-lighting` — Recessed Lighting
* `solar-battery-sizing` — Solar Battery Sizing
* `solar-sizing` — Solar Panel Sizing

**Plumbing & Water (8 tools)**
* `french-drain` — French Drain & Stone
* `pond-volume-liner` — Pond Volume & Liner
* `pool-resurfacing` — Pool Resurfacing
* `pool-volume` — Pool Volume & Pump Sizing Calculator
* `septic-tank-sizing` — Septic Tank Size
* `tankless-water-heater` — Tankless Water Heater Sizing
* `water-heater-sizing` — Water Heater Sizing
* `water-softener-sizing` — Water Softener Sizing

**Outdoor/Decks/Fences (12 tools)**
* `aluminum-fence` — Aluminum Fence
* `artificial-turf` — Artificial Turf & Base
* `chain-link-fence` — Chain Link Fence
* `deck-boards` — Deck Boards
* `fence-materials` — Fence Materials
* `grass-seed` — Grass Seed & Lawn
* `mulch` — Mulch
* `railing-baluster` — Railing & Baluster
* `shed-foundation` — Shed Foundation
* `sod` — Sod & Topsoil Prep
* `vinyl-fence` — Vinyl Fence
* `wood-fence` — Wood Fence

**Homeowner Laws (7 tools)**
* `contractor-rules-by-state` — Contractor rules by state
* `deposit-limits` — Contractor deposit limits by state
* `hiring-a-contractor-rules-by-state` — Hiring a contractor rules by state
* `home-job-readiness-grade` — Home job readiness grade
* `homeowner-rights` — Homeowner rights statutory reference
* `lifespan` — Home component lifespan directory
* `mechanics-lien` — State mechanics lien guides

== Installation ==

1. Upload the `instabids-home-calculators` folder to `/wp-content/plugins/` or install directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. In the Block Editor, add the **Home Project Calculator (InstaBids)** block and pick any tool from the 9 trade categories in the sidebar, or insert `[instabids_calculator slug="paint"]` in a Shortcode block.

== External Services ==

This plugin connects to the public InstaBids embed service on the front end of pages where a calculator block or shortcode is placed (and inside the Block Editor only when the publisher explicitly turns on the opt-in Live Preview toggle) in order to display the interactive tool inside a sandboxed `<iframe>`:

* **Sandboxed calculator widget frames**: `https://instabids.ai/us/embed/calculators/{slug}`
* **Sandboxed homeowner reference frames**: `https://instabids.ai/us/embed/{slug}` (such as `deposit-limits`, `mechanics-lien`, `homeowner-rights`, `lifespan`, `contractor-rules-by-state`, `hiring-a-contractor-rules-by-state`, and `home-job-readiness-grade`)
* **Public calculator dataset reference (optional documentation link)**: `https://instabids.ai/us/calculators/data.csv`

No remote JavaScript is loaded or executed in the WordPress host document; automatic iframe height resizing is performed solely by the bundled local `blocks/calculator/view.js` script listening to origin-isolated height-only `postMessage` events. When a visitor views a post containing an embedded tool, their browser requests the selected sandboxed iframe from `instabids.ai`. No personal user data, WordPress site credentials, cookies, or tracking beacons are transmitted by this plugin. By default, the WordPress admin editor reads only the bundled local `data/catalog.json` file and makes no external requests.

* Service provider: InstaBids Labs, Inc. (`https://instabids.ai`)
* Terms of Service: `https://instabids.ai/terms`
* Privacy Policy: `https://instabids.ai/privacy`

== Frequently Asked Questions ==

= Do I need an InstaBids account or API key? =

No. All 104 embedded tools work immediately with no signup, API key, or configuration page.

= Does this plugin load remote JavaScript on my site? =

No. Each tool renders directly inside a sandboxed `<iframe>` (`loading="lazy"`) and resizes automatically using a tiny local `view.js` script bundled with this plugin.

= Does this plugin add a credit link to my site automatically? =

No. In compliance with WordPress.org Plugin Directory guidelines, the credit link is disabled by default (`credit="off"`). If you explicitly opt in via the block toggle or `credit="on"`, the plugin outputs a plain `Tool by InstaBids` link with `rel="nofollow noopener"`.

= Does the plugin store data in my WordPress database? =

No. Block settings are stored inside standard post content attributes, and the plugin creates no custom database tables or site options.

= What happens if someone enters an unsupported calculator slug? =

The plugin validates every slug against its bundled local allowlist (`data/catalog.json`) and outputs nothing for unsupported slugs.

= Does the plugin work nationwide? =

Homeowners anywhere in the US can post a job; once you send it, InstaBids finds contractors to bid on it. The embedded material and sizing calculators run inside the sandboxed browser iframe using published engineering formulas.

== Screenshots ==

1. Gutenberg block inspector with live search, 9 trade categories, width slider, opt-in live preview toggle, reference-source metadata, and opt-in credit toggle.
2. Interactive home project calculator rendered on the front end inside a responsive sandboxed iframe.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Added `instabids/home-calculator` Gutenberg block (`apiVersion: 3`) with searchable local catalog of 104 live embeddable tools (97 calculators + 7 homeowner reference tools) grouped into 9 trade categories, opt-in live editor preview, and reference-source metadata in the block inspector.
* Added `[instabids_calculator slug="..." max_width="720" credit="off"]` shortcode.
* Implemented direct sandboxed `<iframe>` rendering with bundled local `view.js` height-only `postMessage` resizing (zero remote JS in host DOM), strict allowlist validation, and opt-in-only `rel="nofollow noopener"` brand credit.

== Upgrade Notice ==

= 1.0.0 =
Initial public release of Home Project Calculators & Remodel Tools – InstaBids.
