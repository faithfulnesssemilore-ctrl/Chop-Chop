# Laravel Cloud Deployment Record

## 2026-12-06: Public Object Storage

### Goal

Add persistent public storage for Chop Chop product images without creating a cache, queue, WebSocket service, or additional database.

### Existing resources reused

- Application: `chop-chop`
- Production environment: `production`
- GitHub repository: `faithfulnesssemilore-ctrl/Chop-Chop`
- Branch: `main`
- Region: `us-east-1`
- Existing MySQL schema: `chop_chop`
- Laravel Cloud URL: `https://chop-chop-production-drhyek.laravel.cloud`

### Tools used

- `npx @laravel/cloud-cli`: official Laravel Cloud CLI used to inspect existing resources and create the storage bucket.
- `npx cloud`: CLI alias used for the same read and create operations.
- Laravel Filesystem: application storage API used by the existing product image controllers.
- Flysystem AWS S3 adapter: `league/flysystem-aws-s3-v3`, installed for S3-compatible Laravel Cloud storage.

The deprecated PHP `laravel/cloud-cli` package was removed. The official npm CLI was used instead.

### Why this storage is needed

Laravel Cloud compute storage is ephemeral. Product images written to local `storage/app/public` can disappear or fail to appear consistently after deployment or a scale event.

Laravel Cloud Object Storage keeps uploaded product and variant images outside compute storage. The public bucket is the correct fit because the application exposes product image URLs to storefront users.

### Process used

1. Listed existing buckets.

   ```sh
   npx cloud bucket:list --json -n
   ```

   Result: no existing bucket was attached.

2. Read the bucket creation command syntax.

   ```sh
   npx cloud bucket:create --help
   ```

3. Created one public bucket.

   ```sh
   npx cloud bucket:create --name=chop-chop-public --visibility=public --key-name=production --key-permission=read_write --jurisdiction=us --location-hint=automatic --json -n
   ```

   Created resource:

   - Bucket ID: `fls-a366030b-2a9c-4d74-9e9e-64ef74dfd636`
   - Name: `chop-chop-public`
   - Visibility: public
   - Jurisdiction: US

4. Created a read/write key for the bucket.

   ```sh
   npx cloud bucket-key:create fls-a366030b-2a9c-4d74-9e9e-64ef74dfd636 --name=production --permission=read_write --json -n
   ```

   Created resource:

   - Key ID: `flsk-a3660337-9f93-4bc7-a32c-7b6534eda465`
   - Name: `production`
   - Permission: read/write

5. Attached the key to production as the Laravel `public` disk.

   ```sh
   npx cloud environment:update production --bucket-keys=flsk-a3660337-9f93-4bc7-a32c-7b6534eda465:public --force --json -n
   ```

   Laravel Cloud attached:

   - Bucket ID: `fls-a366030b-2a9c-4d74-9e9e-64ef74dfd636`
   - Key ID: `flsk-a3660337-9f93-4bc7-a32c-7b6534eda465`
   - Laravel disk name: `public`

### Application configuration

The application uses the `public` disk in these flows:

- Product image upload: `app/Http/Controllers/Admin/ProductController.php`
- Product image delete: `app/Http/Controllers/Admin/ProductController.php`
- Additional image upload: `app/Http/Controllers/Admin/AdminProductImageController.php`
- Public URL generation: `app/Models/Product.php` and `app/Models/ProductImage.php`

The storage service is configured in `config/filesystems.php`. The `public` disk must remain public for browser-visible storefront images.

No access-key ID or secret access key is recorded in this file.

### Credential status

The unused duplicate key `flsk-a366030c-99f1-4d66-9159-152e3a11db31` was deleted after confirmation.

Only the production key remains:

- Attached production key: `flsk-a3660337-9f93-4bc7-a32c-7b6534eda465`

### 2026-12-06: First deployment build failure

The first redeployment reached the Laravel Cloud build stage, then failed at `npm ci`.

Cloud reported that `package.json` and `package-lock.json` were out of sync. It specifically identified missing optional WASM packages:

- `@emnapi/core@2.0.0-beta.2`
- `@emnapi/runtime@2.0.0-beta.2`

The PHP Composer install completed successfully. The failure was isolated to npm lockfile resolution.

Repair process:

1. Confirmed a normal local npm install was not sufficient.
2. Identified that Laravel Cloud used npm `11.21.3`.
3. Regenerated `package-lock.json` using the same npm version:

   ```sh
   npx --yes npm@11.21.3 install --package-lock-only --ignore-scripts
   ```

4. Verified the exact clean-install command:

   ```sh
   npx --yes npm@11.21.3 ci --ignore-scripts
   ```

5. Built the frontend successfully.
6. Ran all 123 Laravel tests successfully.

No dependency versions or application code were changed as part of this repair; only the npm lockfile was regenerated.

### 2026-12-06: Build command corrected and deployment succeeded

The Cloud build command was changed from `npm ci` to:

```sh
npm install --ignore-scripts --no-audit --no-fund
npm run build
```

The production redeploy was initiated with:

```sh
npx cloud deploy chop-chop production -n
```

Deployment result:

- Deployment ID: `depl-a3660d4b-5705-4f14-8f38-9b8689aa79fd`
- Status: succeeded
- Duration: 1 minute 21 seconds
- Production URL: `https://chop-chop-production-drhyek.laravel.cloud`
- Health check: `/up` returned HTTP 200
- Database schema remains attached
- Public bucket and production key remain attached

The local npm lockfile was also regenerated with npm 11.21.3. It remains a local modified file until committed and pushed.

### Required final checks

Before redeployment, verify:

- The production environment displays the bucket as attached.
- A source push or manual deployment will run migrations.
- Uploaded product images are tested in the production environment.

No Cloudflare domain or R2 configuration was changed in this step.

## Production environment variables

Use [`.env.production.example`](../../.env.production.example) as the configuration template. Laravel Cloud injects database and object-storage values when resources are attached. Store real secrets in Laravel Cloud environment variables or Secrets Manager.

Required production groups:

- Application: `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_NAME`
- Database: Cloud-injected MySQL values
- Storage: Cloud-injected public bucket values and `FILESYSTEM_DISK=public`
- Sessions and cache: `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`
- Queue: `QUEUE_CONNECTION=database` until managed queues are justified
- Mail: `MAIL_MAILER=resend` after Resend is attached
- Google: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- Paystack: `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET`, `PAYSTACK_RESERVATION_MINUTES`

Do not commit `.env.production` or secret values.

## Brevo email

Brevo mail delivery uses the Symfony Brevo API bridge.

Required packages:

- `symfony/brevo-mailer`
- `symfony/http-client`

Laravel configuration:

- `config/services.php`: `brevo.key` reads `BREVO_API_KEY`
- `config/mail.php`: the `brevo` mailer uses transport `brevo`
- `app/Providers/AppServiceProvider.php`: registers the Brevo API transport
- `.env.production.example`: sets `MAIL_MAILER=brevo` and includes `BREVO_API_KEY`

The local `.env.example` keeps `MAIL_MAILER=log`. Production should switch to Brevo only after `BREVO_API_KEY` is configured in Laravel Cloud and the Brevo sender domain is verified.

## 2026-12-06: GitHub Actions unit-suite failure

GitHub Actions reported:

```text
Test directory "/home/runner/work/Chop-Chop/Chop-Chop/tests/Unit" not found
```

The repository had removed the Laravel example unit test, but `phpunit.xml` still declared a Unit test suite. The suite declaration was removed. The CI workflow now runs all tests found in `tests/Feature`.
