# Cross Party Link — Dolibarr Module

A Dolibarr module that adds a **cross-party linking panel** to vendor invoice, purchase order, customer order, customer invoice, and shipment cards, allowing documents owned by *different* third parties to be linked together.

---

## The Problem

Dolibarr's native "link related object" UI scopes its search to the current document's third party (`fk_soc`). If you need to link a document from Party A to a document from Party B, the native UI offers no results — even though the underlying `llx_element_element` table has no such restriction.

**A common real-world example:** you import goods from a supplier (Party 1) and use a customs broker or freight forwarder (Party 2) to clear the shipment. You need to link the broker's duty/fee invoice back to the original purchase order or shipment from Party 1 to track the true landed cost. The native UI cannot do this.

---

## What It Does

Adds a **Cross-Party Links** panel directly on supported card pages, below the native linked objects section. The panel lets you:

1. Select the target document type
2. Search by reference across *all* third parties
3. Click **Link** to create a bidirectional link in `llx_element_element`

The link is then visible in both directions through Dolibarr's linked objects display (including the [Linked Object Tree](https://github.com/ATM-Consulting/dolibarr_module_linkedobjecttree) community module if installed).

---

## Supported Object Types

The panel appears on cards for these object types, and each can link to any of the others:

| Card page | Dolibarr object |
|---|---|
| Vendor invoice | `FactureFournisseur` |
| Purchase order | `CommandeFournisseur` |
| Customer order | `Commande` |
| Customer invoice | `Facture` |
| Shipment | `Expedition` |

---

## Requirements

- **Dolibarr** 16.0 or later (tested on 22.x and 23.x)
- **PHP** 7.0 or later
- The following Dolibarr modules must be enabled as needed for the object types you want to link: *Suppliers*, *Orders*, *Invoices*, *Shipments*

---

## Installation

1. Download the latest `crosspartylink-X.Y.Z.zip` from the [Releases](https://github.com/zacharymelo/crosspartylink/releases) page
2. In Dolibarr, go to **Home → Setup → Modules/Applications**
3. Click **Deploy/install an external module** (the upload icon at the top)
4. Upload the zip — Dolibarr will extract it automatically
5. Find **Cross Party Link** in the module list and toggle it on

---

## Usage

1. Open any supported card (e.g. a vendor invoice from your customs broker)
2. Scroll below the linked objects section — you will see the **Cross-Party Links** panel
3. Select the document type you want to link to from the dropdown
4. Type part of the reference in the search box and click **Search**
5. Results show the reference and company name so you can confirm the right document
6. Click **Link** — the page reloads and the linked document appears in the linked objects tree

To **remove** a cross-party link, use the native unlink (×) button in Dolibarr's linked objects section — cross-party links are stored in the same `llx_element_element` table as native links and are removed the same way.

---

## How It Works

- Uses Dolibarr's `llxFooter` hook to inject the panel HTML inside the card's content area on supported pages
- Uses Dolibarr's `doActions` hook to intercept the `addcrosspartylink` POST action and call `CommonObject::add_object_linked()` to write the `llx_element_element` row
- An AJAX endpoint (`ajax/search_crossparty.php`) handles reference search without a company filter — the only intentional departure from Dolibarr's native behaviour
- All type values are validated against a server-side whitelist before any database operation
- User permissions are checked per object type before search results are returned and before a link is created

---

## Development

```bash
# Clone and start a local Dolibarr instance
git clone https://github.com/zacharymelo/crosspartylink.git
cd crosspartylink
docker compose up -d
```

The `docker-compose.yml` mounts `./module` directly into `custom/crosspartylink/` inside the container, so file edits are reflected immediately without reinstalling.

**To build a release zip:**
```bash
TMPDIR=$(mktemp -d) && cp -r module "$TMPDIR/crosspartylink" && \
  cd "$TMPDIR" && zip -r ~/crosspartylink-X.Y.Z.zip crosspartylink/ && \
  rm -rf "$TMPDIR"
```

---

## License

GNU General Public License v3.0 — see [LICENSE](LICENSE) for the full text.

This module integrates directly with Dolibarr (GPL v3) and is itself distributed under GPL v3. Any modifications you distribute must also be made available under the same license.
