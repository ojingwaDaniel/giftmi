# Merrivanta Project Progress

## Status

- Phase 1: project inspection and architecture — complete and approved.
- Phase 2: authentication and role authorization foundation — implemented and verified.
- Phase 3: seller application and approval — implemented and verified.
- Landing-page design — implemented; catalog cards are editorial sample content pending catalog modules.
- Next: configurable categories, occasions, and seasonal campaigns.

## Baseline

- Laravel Framework 13.44.1; PHP 8.5.12; Composer 2.9.7.
- Frontend uses Laravel Vite and Tailwind CSS; Vue is not installed yet.
- `npm install` installed package dependencies and generated `package-lock.json`, resolving the missing Vite executable.
- Database includes Laravel defaults plus roles, permissions, seller profiles, and seller verification documents.
- Laravel Boost 2.10.4 is installed and its guidelines were generated.

## Architecture decisions

- Build a modular Laravel monolith; embed Vue in Laravel resources when storefront and dashboards are implemented.
- Use normalized role and permission tables, with server-side middleware and policies for authorization.
- A checkout creates one parent order and seller-specific child orders; payment and seller settlement use separate records and an auditable ledger.
- Use integer minor currency units and explicit currency codes for monetary values.
- Seller and customer delivery confirmations remain separate; disputes pause completion and settlement.

## Implemented modules

- User registration and session login/logout routes with dedicated Form Requests.
- Generic roles, permissions, and their many-to-many relationships.
- Customer, seller, administrator, and super-administrator role seed data.
- Role middleware alias and basic role/permission helper methods on User.
- Seller applications with private brand assets and verification uploads.
- Admin application queue, authorized private-document download, approval/rejection, and seller role assignment after approval.
- Responsive Merrivanta landing page with gift, service, occasion, and seller sections.

## Important routes

- `GET /` — public Merrivanta landing page; featured listings are sample content until catalog tables and seller dashboards exist.
- `GET, POST /register` — customer account registration.
- `GET, POST /login` — session authentication.
- `POST /logout` — authenticated session logout.
- `GET, POST /seller/application` — apply and view application status.
- `GET /admin/seller-applications` — permission-protected review queue.
- `GET /admin/seller-applications/{sellerProfile}` — review application and documents.
- `POST /admin/seller-applications/{sellerProfile}/approve|reject` — review decisions.

## Key models

- `User` — account identity and role/permission checks.
- `Role` — named application role.
- `Permission` — named permission.
- `SellerProfile` — one business application per user, including the review state.
- `SellerVerificationDocument` — privately stored verification and brand files.

## Business rules

- Public registration can only assign the customer role.
- Passwords require at least 12 characters and are hashed through the User model cast.
- Login attempts are rate limited by normalized email and IP address.
- Seller applications begin as pending and do not grant seller access.
- Only users with the seller-review permission can download documents or approve/reject an application.
- An approval assigns the seller role; rejection requires a reason.
- Uploaded documents and brand images remain on the private local disk.
- Dashboard route authorization must be enforced server-side.

## Outstanding work

- Email verification and password reset flows are not yet implemented.
- Application review is implemented, but a full administrator dashboard remains pending.
- Vue, product/service catalog, dynamic storefront listings, categories, orders, Paystack, ledger, delivery confirmation, and full dashboards remain pending.
