# Online Ordering Flow

## Customer Flow

1. Customer opens Menu or Online Ordering page.
2. Customer browses categories and featured dishes.
3. Customer opens a food item or taps add to cart.
4. Customer customizes item:
   - Size
   - Spice level
   - Protein
   - Add-ons
   - Special instructions
5. Customer reviews cart.
6. Customer applies coupon.
7. Customer selects pickup or delivery.
8. Customer enters contact details and address if delivery.
9. Customer chooses payment:
   - Stripe card payment
   - PayPal
   - Cash on delivery
10. Customer places order.
11. Customer receives order confirmation email.
12. Restaurant receives WooCommerce order notification.

## Cart Page Requirements

- Dish name and variation/add-on details.
- Quantity controls.
- Remove item.
- Coupon field.
- Pickup/delivery note.
- Suggested add-ons: drinks, desserts, sides.
- Cart total and checkout CTA.

## Checkout Requirements

- Contact details.
- Pickup/delivery selection.
- Delivery address.
- Delivery instructions.
- Preferred pickup time if supported.
- Payment method.
- Order notes.
- Terms and refund policy link.

## Payment Setup

### Online Payments

- Stripe or WooPayments for cards, Apple Pay, Google Pay where supported.
- PayPal for PayPal wallet and local supported options.

### Offline Payments

- Cash on delivery.
- Cash on pickup.
- Bank transfer only for catering or bulk orders if needed.

## Order Statuses

| Status | Meaning |
| --- | --- |
| Pending payment | Customer has not completed payment |
| Processing | Paid order received and kitchen should prepare |
| On hold | Cash on delivery or manual review |
| Completed | Order fulfilled |
| Cancelled | Order cancelled |
| Refunded | Refund issued |
| Failed | Payment failed |

## Restaurant Admin Flow

- Staff reviews WooCommerce order.
- Staff checks pickup/delivery method.
- Kitchen prepares order.
- Staff updates status.
- Optional printer/POS integration for phase two.

