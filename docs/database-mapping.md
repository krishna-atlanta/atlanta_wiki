# Atlanta Database Mapping (Phase 2)

Phase 2 is read-only. The CI4 application makes no schema or data changes to `atlanta_local_db`.

| Table | Purpose and important columns | CI4 model / relationship | Phase 2 use and future work |
| --- | --- | --- | --- |
| `product_categories` | Public category: `id`, `name`, `title`, `short_description`, `features_img`, `status` | `ProductCategoryModel`; `id` → `products.pro_cat` | Lists active (`status = 1`) categories. Add a unique slug only in a planned migration. |
| `products` | Product: `id`, `pro_name`, `title`, `description`, `image`, `pro_cat`, `status` | `ProductModel`; `pro_cat` is a legacy varchar category ID | Drives public product pages. Preserve the varchar relationship until a tested migration. |
| `product_feature` | Feature: `pro_id`, `feature_name`, `feature_description`, `image`, `status` | `ProductFeatureModel`; `pro_id` → `products.id` | Read method prepared; not loaded by the current UI. |
| `product_specification` | Specifications: `product_id`, `name`, `value`, `ordering`, `status` | `ProductSpecificationModel`; `product_id` → `products.id` | Read method prepared; not public yet. |
| `product_usecase` | Use cases: `product_id`, `name`, content fields, `status` | `ProductUsecaseModel`; `product_id` → `products.id` | Read method prepared; not public yet. |
| `pro_image` | Legacy 3D/image reference: `pro_id`, `pro_img` | `ProductImageModel`; `pro_id` → `products.id` | Read method prepared; validate asset handling before publication. |
| `wiki_category` | Wiki category: `id`, `name`, `status`, `sort_order` | `WikiCategoryModel` | Read-only method prepared; protected documentation is not rendered. |
| `wiki_subcategory` | Product/category subcategory: `pid`, `wiki_category`, `subcategory`, `status` | `WikiSubcategoryModel`; `pid` → product, `wiki_category` → wiki category | Existing hierarchy retained; formal foreign keys are a future migration. |
| `wiki_content` | Wiki article: `pid`, `wiki_category`, `wiki_subcategory`, `discription`, `status` | `WikiContentModel` | Only safe title lookup is prepared; body content remains protected. |
| `users` | User accounts, passwords, OTP fields, verification/status | None | Not used. Treat passwords/OTP as sensitive; replace legacy flows in a later auth phase. |
| `admin` | Admin accounts and roles | None | Not used. The legacy plaintext password record must be remediated outside Phase 2. |
| `trusted_devices` | Remembered-device tokens and expiry | None | Not used; tokens must never be exposed or logged. |
| `password_resets` | Reset tokens and creation timestamp | None | Not used; future work should hash and expire tokens safely. |
| `user_analytics` | Session, location, page/action activity | None | Not used; define consent and retention before future integration. |

## Compatibility, Security, and Performance

Routes use numeric IDs (`/products/2`, `/product/1`) because the existing schema has no slug field. Controller route constraints accept only integers, and all database reads use Query Builder conditions with explicit columns. Database exceptions are logged server-side and return the normal production error view; credentials stay in `.env`.

The landing page fetches all active products for the displayed categories in one query and groups them in PHP, avoiding a category-by-category N+1 query. Recommended future indexes, after production query-plan review: `products(status, pro_cat)`, `product_categories(status)`, `wiki_content(pid, status, wiki_category, sort_order)`, and `wiki_subcategory(pid, wiki_category, status, sort_order)`. Existing mixed engines, charsets, varchar date fields, and legacy varchar relationships should be normalized only through a separately tested migration plan.
