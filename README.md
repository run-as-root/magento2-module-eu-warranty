# EU Warranty for Magento 2

<p>
  <picture>
    <source media="(prefers-reduced-motion: no-preference)" srcset="docs/images/eu-warranty-hero.svg">
    <img src="docs/images/eu-warranty-hero.png" alt="An EU legal guarantee notice sliding out of an order confirmation envelope" width="1280">
  </picture>
</p>

Give shoppers a [storefront page](#the-eu-warranty-page) for the EU legal guarantee notice and include it in [order confirmations](#order-confirmation-email) as an inline image or a PDF. Choose from 24 languages per store view. You can enable the page and the email independently.

<p>
  <a href="docs/images/luma-desktop.png"><img src="docs/images/luma-desktop.png" width="60%" alt="Luma desktop showing the English legal guarantee notice and link to Your Europe"></a>
  <a href="docs/images/luma-mobile.png"><img src="docs/images/luma-mobile.png" width="36%" alt="The same notice scaled to fit the Luma mobile page"></a>
</p>

*Luma on Magento 2.4.9 · Desktop 1024 × 980 and mobile 390 × 844. Select a screenshot to enlarge it.*

## Installation

Run these commands from the Magento project root with PHP 8.2 or later.

```bash
composer require run-as-root/module-eu-warranty
bin/magento module:enable RunAsRoot_EuWarranty
bin/magento setup:upgrade
bin/magento cache:flush
```

For a Hyvä storefront, follow the [Hyvä installation guide](https://github.com/run-as-root/magento2-module-eu-warranty-hyva#installation). The compatibility package also installs the base module.

## Configuration

Open **Stores > Configuration > General > EU Warranty Information** and select the store view. Both the page and email are off by default.

Under **General**, set **Notice Language**. This selects the storefront SVG, email PNG, PDF and link to [Your Europe](https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/index_en.htm). An empty selection uses English. The store locale controls the surrounding text, including the link label.

<details>
<summary>Magento Admin · Page and PDF settings · 1440 × 1460</summary>

[![EU Warranty Information with the custom path legal/warranty, H1 heading and PDF delivery enabled](docs/images/configuration.png)](docs/images/configuration.png)

</details>

## The `/eu-warranty` page

Set **Notice Page > Enabled** to **Yes**, save and add a link to `/eu-warranty` in your CMS footer or navigation. The module provides the page and leaves link placement to your theme.

| Notice Page setting | Effect |
| --- | --- |
| **Custom URL** | Adds a second path such as `legal/warranty`. The original `/eu-warranty` still works. |
| **Meta Title** | Sets the browser tab title. Defaults to “Legal Guarantee”. |
| **Show H1 Heading** | Displays the heading above the notice. Off by default. |
| **H1 Heading** | Sets the visible heading when enabled. Defaults to “Legal Guarantee”. |

Disabling the page turns off both paths. If you still use 0.10.1, [clear and save the custom URL first](https://github.com/run-as-root/magento2-module-eu-warranty/issues/2) to avoid a routing loop on the old path.

To add a CMS block above or below the notice, create a widget under **Content > Elements > Widgets**. In the layout update, choose **Specified Page > EU Warranty Notice Page**, then **EU Warranty Notice - Before** or **EU Warranty Notice - After**.

## Order Confirmation Email

> [!WARNING]
> If you run module version 0.10.1 on Magento 2.4.7, choose **Insert into HTML**. The PDF format in that release [can prevent order confirmations from being sent](https://github.com/run-as-root/magento2-module-eu-warranty/issues/1).

Set **Include Warranty Notice** to **Yes** and choose a **Notice Format**. The examples below show the same order with the [layout directive](#layout-directive) placed after the order items.

| Insert into HTML | Attach as PDF (default) |
| --- | --- |
| The email shows the notice image and a link to the full text. | The email shows the link, with the notice attached as `legal-guarantee.pdf`. |
| [![Order totals followed by the notice and link in the email body](docs/images/order-email-inline.png)](docs/images/order-email-inline.png) | [![Order totals with the link and a separate legal-guarantee.pdf attachment](docs/images/order-email-pdf.png)](docs/images/order-email-pdf.png) |

*Order confirmations captured in Mailpit on Magento 2.4.9 · HTML 930 × 1340 and PDF 930 × 842.*

Magento attaches the PDF to the order confirmation and its copies even without a template edit. Enter **PDF File Name** without the extension. Leave it blank for `eu-warranty.pdf`.

## Inserting the notice into the order email

To display the image or link in the email body, update both **New Order** and **New Order for Guest**. If you create templates under **Marketing > Communications > Email Templates**, assign them under **Stores > Configuration > Sales > Sales Emails > Order**.

### Layout directive

Add this line next to `sales_email_order_items` in each template.

```
{{layout handle="eu_warranty_email_notice" order_id=$order_id area="frontend"}}
```

The block uses the order’s store view, adapts to the selected format and renders nothing when email inclusion is off.

### Custom markup

Keep the layout directive and override [the email template](view/frontend/templates/email/notice.phtml) in your theme at `RunAsRoot_EuWarranty/templates/email/notice.phtml`.

You can also use **Insert Variable > Warranty Notice** to write the markup directly in an order email. When the notice is disabled, `enabled`, `html` and `pdf` are false and both URLs are empty.

> [!WARNING]
> On 0.10.1, use the layout directive. [Disabling the notice with manual variables can break the entire confirmation](https://github.com/run-as-root/magento2-module-eu-warranty/issues/5).

```html
{{depend warranty_notice.enabled}}
    {{if warranty_notice.html}}
        <img src="{{var warranty_notice.image_url}}" alt="{{trans 'EU legal guarantee notice'}}"
             width="600" style="max-width:100%; height:auto;" />
    {{/if}}
    <a href="{{var warranty_notice.full_text_url}}">{{trans 'Read the full legal guarantee information'}}</a>
{{/depend}}
```
