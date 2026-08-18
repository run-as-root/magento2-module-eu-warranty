# RunAsRoot_EuWarranty

Displays the official EU legal guarantee notice (EU Warranty Notice) on a dedicated storefront page and in order confirmation emails.

## Configuration

**Stores > Configuration > General > EU Warranty Information > Warranty Notice**

- **Enabled** — turns the notice on for the `/eu-warranty` page and (optionally) for emails. Scoped per store view.
- **Notice Language** — the notice language (defaults to English). Must be selected, otherwise the notice is not shown.
- **Show in Order Confirmation Email** — whether to show the notice in the order confirmation email (see below on how to insert it into the template).
- **Email Section Title** — section heading shown in the email. Leave empty to fall back to "Legal Guarantee".

The full-text URL (`full_text_url`) is computed automatically from the selected language (`europa.eu/.../index_<lang>.htm`) and is not configurable.

## The `/eu-warranty` page

The page is created automatically by the module but isn't linked anywhere — add a link to it manually (e.g. via the CMS footer editor).

## Inserting the notice into the order email

There are two ways to do this. **Both require Notice Language to be selected, Enabled = Yes, and (for the email) Show in Order Confirmation Email = Yes** — otherwise the notice simply won't render.

### Option 1 — layout handle (recommended)

Add a single line to the email template (e.g. next to `sales_email_order_items`):

```
{{layout handle="eu_warranty_email_notice" order_id=$order_id area="frontend"}}
```

The block resolves the notice itself and renders nothing if it's disabled — no extra guarding needed.

### Option 2 — manually, via variables

If you need full control over the markup, use the `warranty_notice.*` variables pushed into the email template by the observer. They're also available in the template editor's **Insert Variable...** popup, under their own **"Warranty Notice"** group.

```
{{depend warranty_notice.enabled}}
<table width="100%" cellspacing="0" cellpadding="0" border="0" role="presentation">
    <tr>
        <td style="padding: 20px 0;">
            {{if warranty_notice.section_title}}
            <h3 style="margin: 0 0 10px;">{{var warranty_notice.section_title}}</h3>
            {{/if}}
            <img src="{{var warranty_notice.image_url}}"
                 alt="{{trans 'EU legal guarantee notice'}}"
                 width="600"
                 style="display:block; width:100%; max-width:600px; height:auto; border:1px solid #000; background-color:#fff;"/>
            <p style="margin: 10px 0 0;">
                <a href="{{var warranty_notice.full_text_url}}">
                    {{trans 'Read the full legal guarantee information'}}
                </a>
            </p>
        </td>
    </tr>
</table>
{{/depend}}
```

**Important:** the inner conditional block uses `{{if warranty_notice.section_title}}`, not `{{depend}}` — both would otherwise share the same parent `{{depend warranty_notice.enabled}}`, and two nested `{{depend}}` blocks with the same directive name break the template parser (the outer block closes at the first `{{/depend}}}` it finds, i.e. the inner block's closing tag). Don't change `{{if}}` back to `{{depend}}` here.
