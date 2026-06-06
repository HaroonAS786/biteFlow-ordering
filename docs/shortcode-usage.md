# Starter Plugin Shortcodes

These shortcodes are available when the optional `biteflow-restaurant-core` plugin is installed.

## Food Grid

Show food cards from WooCommerce products if WooCommerce is active, otherwise from the demo food item CPT.

```text
[biteflow_food_grid limit="8"]
```

Filter by category:

```text
[biteflow_food_grid category="mains" limit="6"]
```

Show featured dishes:

```text
[biteflow_featured_dishes limit="4"]
```

Show today's special:

```text
[biteflow_food_grid special="true" limit="1"]
```

## Reservation Form

```text
[biteflow_reservation_form]
```

Custom title:

```text
[biteflow_reservation_form title="Book Your Table"]
```

## Opening Hours

```text
[biteflow_opening_hours]
```

## WhatsApp Order Button

```text
[biteflow_whatsapp_order number="15550000000" text="Hi, I would like to place an order." label="WhatsApp Order"]
```

