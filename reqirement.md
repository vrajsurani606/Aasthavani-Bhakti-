# MASTER PROJECT PROMPT — BHAKTI DEVOTIONAL STREAMING PLATFORM

## 1. ROLE & PROJECT OBJECTIVE

Act as a senior software architect, Laravel backend developer, Flutter mobile application developer, UI/UX designer, database engineer, API security specialist, and DevOps engineer.

Build a complete, production-ready devotional streaming platform inspired by the general functionality of Bhakti applications. Create an original brand, original user interface, and maintainable codebase. Do not copy another app's proprietary design, assets, or source code.

The platform must include:

1. Android and iOS mobile application.
2. Complete web-based Admin Panel.
3. Secure REST API for all mobile app operations.
4. User authentication using mobile number and OTP.
5. Devotional video and audio streaming.
6. Episode-wise content management.
7. Categories, languages, profiles, and subscriptions.
8. Free trial and paid subscription plans.
9. Secure media access and subscription enforcement.
10. Deployment documentation and testing.

The final result must be a working application, not just UI screens, mockups, or static dashboards.

## 2. REQUIRED TECHNOLOGY STACK

Use the following architecture unless the existing repository requires a compatible alternative.

### Backend and Admin Panel
- Laravel 12 or the latest compatible stable Laravel version.
- PHP 8.2 or newer, compatible with the selected Laravel version.
- MySQL 8+ or a compatible MariaDB version.
- Laravel REST API with versioned endpoints under /api/v1.
- Laravel authentication using Sanctum or an appropriately designed mobile token authentication mechanism.
- Laravel queues for background processing.
- Laravel scheduler for subscription expiry and scheduled tasks.
- Redis where useful and available.
- Laravel validation, policies, middleware, events, notifications, and API resources.

### Mobile Application
- Flutter with Dart.
- Android and iOS support.
- Responsive layouts for different mobile screen sizes.
- Secure token storage using platform-appropriate secure storage.
- Audio and video playback with background audio support where applicable.
- Push notification integration designed for Firebase Cloud Messaging.

### Media Storage
- Local storage for development.
- S3-compatible object storage for production.
- Configurable CDN integration.
- Support for external transcoding and HLS streaming when required.
- Do not load large video files directly into application memory.

### Engineering Requirements
- Clean architecture and separation of responsibilities.
- Environment-based configuration.
- Reusable UI components.
- Database migrations, factories, and seeders.
- Automated tests.
- Proper error handling and structured logging.
- No hardcoded production credentials, OTPs, or payment secrets.

First inspect the existing project files and environment. Reuse working code where appropriate. If starting from scratch, establish a clean project structure and explain the setup commands.

## 3. USER AUTHENTICATION — MOBILE NUMBER + OTP

Implement complete OTP-based authentication.

Required functionality:
- Enter mobile number with country calling code.
- Country selector with search.
- Send OTP through a configurable SMS provider.
- OTP verification screen with countdown timer.
- Resend OTP with rate limiting.
- OTP expiry and attempt limits.
- New user registration after successful verification.
- Existing user login.
- Logout from current device.
- Logout from all devices.
- Session and token revocation.
- Account deletion request.
- Optional account recovery using the verified mobile number.

Security:
- Never accept an OTP merely because it is correctly formatted.
- Never hardcode a production OTP such as 123456.
- Development OTPs must be available only through a clearly restricted local testing configuration.
- Store OTPs securely, preferably as hashes.
- Apply rate limits per phone number, IP address, and device where appropriate.
- Prevent OTP enumeration and abuse.
- Do not reveal whether an arbitrary phone number belongs to an existing account.
- Integrate an actual SMS gateway through environment configuration.

Create clear provider interfaces so the SMS provider can be changed without rewriting the authentication system.

## 4. HOME SCREEN AND NAVIGATION

Create a polished, modern devotional streaming experience.

Main navigation:
- Home
- Explore
- Audio
- My Library
- Profile

Home screen sections should be configurable through the Admin Panel:
- Featured devotional banner.
- Continue Listening.
- Continue Watching.
- Popular Bhajans.
- Recently Added.
- Trending Videos.
- New Audio Episodes.
- Spiritual Discourses.
- Katha Series.
- Daily Devotion.
- Recommended Categories.
- Premium Content.
- Language-based collections.

Each section must be manageable from the backend. The administrator should be able to enable, disable, reorder, and configure home screen sections.

Use original visual assets, elegant typography, devotional imagery, smooth animations, clear content cards, loading skeletons, and meaningful empty states.

Design for a premium, calm, spiritual atmosphere. Avoid generic template-like UI and unnecessary gradients.

## 5. CONTENT CATEGORIES

Implement a flexible category system.

Example categories:
- Bhajans
- Aarti
- Mantras
- Kirtan
- Bhagavad Gita
- Ram Katha
- Krishna Katha
- Shiv Bhakti
- Hanuman Bhakti
- Meditation
- Spiritual Discourses
- Festivals
- Morning Prayers
- Evening Prayers

Administrators must be able to create, edit, delete, reorder, publish, and unpublish categories.

Category fields:
- Name and localized translations.
- Slug.
- Description.
- Thumbnail and banner.
- Parent category, if required.
- Display order.
- Active status.
- SEO metadata for applicable web pages.

Support nested categories where appropriate. Prevent deleting categories that still have dependent content unless a safe reassignment or deletion strategy is provided.

## 6. VIDEO SERIES AND EPISODE MANAGEMENT

This is a core feature and must be implemented completely.

Content hierarchy:

Series → Seasons (optional) → Episodes

A series may also contain episodes directly without seasons.

Series fields:
- Title.
- Description.
- Thumbnail.
- Banner.
- Category.
- Available languages.
- Artist, speaker, or narrator.
- Total episode count.
- Content type.
- Free or premium access.
- Publication status.
- Featured status.
- Publication date.

Episode fields:
- Series ID.
- Optional season ID.
- Episode number.
- Episode title.
- Description.
- Thumbnail.
- Video source or uploaded media asset.
- Duration.
- Language.
- Subtitle tracks where available.
- Free or premium access.
- Scheduled publication date.
- Publication status.
- Display order.

Required functionality:
- Upload or import video media.
- Create, edit, reorder, publish, and unpublish episodes.
- Bulk episode management.
- Episode-wise thumbnails and descriptions.
- Automatic next-episode navigation.
- Previous and next episode controls.
- Continue Watching.
- Playback progress saving.
- Resume playback from the last position.
- Related episodes and recommended series.
- Search and filtering by category, language, series, and artist.

Do not treat the video file itself as an episode record. Maintain separate media asset records and episode metadata.

## 7. AUDIO AND AUDIO EPISODES

Implement an independent audio content management system.

Support:
- Individual audio tracks.
- Audio series.
- Episode-wise audio content.
- Bhajans, mantras, aartis, kathas, and discourses.
- Artist and narrator information.
- Album or collection details.
- Audio thumbnails.
- Duration and track ordering.
- Multiple languages.
- Free and premium access.
- Publication scheduling.

Audio player functionality:
- Play and pause.
- Seek forward and backward.
- Playback speed selection.
- Background audio playback.
- Lock-screen playback controls where supported.
- Continue Listening.
- Resume playback.
- Queue and playlist management.
- Repeat and shuffle where appropriate.
- Favorite tracks.
- Recently played history.
- Download for offline listening only if explicitly enabled and securely implemented.

Audio should continue playing when users navigate between screens, subject to operating system restrictions.

## 8. PROFILE AND ACCOUNT SETTINGS

The user profile must remain simple.

Required profile fields:
- Country.
- Sex/gender selection, optional.
- Account mobile number.
- Email address.

The mobile number is the primary verified login identifier.

Profile functionality:
- Edit country.
- Select gender or prefer not to say.
- Add or update email.
- Verify email if required.
- Display verified mobile number.
- View current subscription.
- Manage subscription.
- View listening and viewing history.
- Manage favorites.
- Language preference.
- Notification preferences.
- Privacy policy.
- Terms and conditions.
- Help and support.
- Logout.
- Delete account.

Do not collect unnecessary personal information. Email must be unique when supplied, and updates must follow appropriate verification rules.

Country selection must not automatically imply gender, language, or religion.

## 9. MULTI-LANGUAGE SUPPORT

Implement multilingual functionality throughout the platform.

The system must support:
- Translated mobile app interface.
- Localized content titles and descriptions.
- Language-specific categories.
- Language-specific audio and video episodes.
- Language filters and search.
- Localized subscription plan descriptions.
- Localized notifications and important system messages.
- A language selector in the app and, where relevant, the Admin Panel.

Prepare the architecture for English, Hindi, Gujarati, Sanskrit, and additional languages.

Administrators must be able to add supported languages and manage translations without changing application code for each new language.

Use translation tables or a maintainable localization architecture. Avoid storing all translations in one unstructured text field.

If a translation is unavailable, use a clearly defined fallback language.

## 10. SUBSCRIPTION PLANS AND FREE TRIALS

Build a complete subscription and entitlement system.

Administrators must be able to create plans such as:
- Free Plan.
- Free Trial.
- Monthly Premium.
- Quarterly Premium.
- Annual Premium.

Plan fields:
- Plan name and localized description.
- Price and currency.
- Billing interval.
- Duration.
- Trial duration.
- Access to audio.
- Access to video.
- Access to premium categories or specific content.
- Download permissions.
- Simultaneous device limit, if required.
- Active/inactive status.
- Display order.
- Plan-specific restrictions.

Trial requirements:
- Configurable trial duration.
- Trial eligibility rules.
- One-time trial eligibility per account, with appropriate abuse prevention.
- Trial start and expiry timestamps.
- Automatic expiry.
- Clear display of trial remaining time.
- Conversion to a paid plan only through a valid, user-authorized purchase or renewal flow.
- No automatic charge without appropriate disclosure, consent, and payment-provider authorization.

Subscription states:
- Trial.
- Active.
- Expired.
- Cancelled.
- Payment Pending.
- Past Due, where applicable.
- Refunded.

Implement server-side entitlement checks for every protected media request.

Do not rely on hiding premium buttons in the mobile UI as the security mechanism.

## 11. PAYMENTS AND BILLING

Create a payment integration layer that can support appropriate providers such as Razorpay and other supported payment gateways.

For digital content sold inside mobile apps, follow the applicable Apple App Store and Google Play billing policies. Use their required billing systems where applicable, and use web payment gateways only in permitted flows.

Features:
- Plan selection.
- Order creation.
- Payment initiation.
- Verified payment callbacks or webhooks.
- Signature verification.
- Idempotent payment processing.
- Subscription activation after confirmed payment.
- Failed payment handling.
- Renewal and cancellation handling.
- Payment history.
- Receipts and transaction references.
- Refund status tracking.
- Administrative payment reports.

Never activate a paid subscription solely because the mobile client reports that payment succeeded.

Never store raw payment card details.

## 12. COMPLETE ADMIN PANEL

Build a secure, responsive, professional Admin Panel.

Dashboard:
- Total users.
- New registrations.
- Active subscribers.
- Active trials.
- Expired subscriptions.
- Total published videos.
- Total published audio tracks.
- Total series and episodes.
- Payment statistics.
- Recent user activity.
- Popular content.
- Content engagement statistics.

Admin modules:

A. User Management
- Search and filter users.
- View account details.
- View subscription status.
- View watch and listening history, subject to privacy controls.
- Suspend or reactivate accounts.
- Manage support requests.
- Handle account deletion requests.

B. Categories
- Create and manage categories.
- Manage translations, images, ordering, and visibility.

C. Video Management
- Create series and seasons.
- Upload and manage episodes.
- Configure access permissions.
- Schedule publications.
- Manage subtitles and language versions.

D. Audio Management
- Manage albums, collections, series, tracks, and episodes.
- Upload or import audio.
- Set track ordering and access rules.

E. Media Library
- Track media assets.
- Store file metadata, storage keys, duration, size, and processing status.
- Manage thumbnails and subtitles.
- Monitor upload and transcoding failures.
- Prevent unauthorized public exposure of premium files.

F. Plans and Subscriptions
- Create and update plans.
- Configure trials.
- View subscriptions.
- Track renewals, cancellations, expiry, and refunds.
- Maintain a subscription event history.

G. Payments
- Transactions.
- Payment failures.
- Refund records.
- Gateway references.
- Reconciliation reports.

H. Home Screen Management
- Banners.
- Featured content.
- Home screen sections.
- Section ordering.
- Scheduled campaigns.

I. Languages and Translations
- Manage supported languages.
- Translate UI and content metadata.
- Configure fallback language.

J. Notifications
- Push notifications.
- New episode announcements.
- Content updates.
- Subscription expiry reminders.
- Scheduled notifications.
- Notification delivery logs.

K. CMS and Settings
- About Us.
- Contact Us.
- FAQs.
- Privacy Policy.
- Terms and Conditions.
- App configuration.
- Social links.
- Support settings.
- Media storage settings.
- SMS configuration.
- Payment gateway configuration.
- Maintenance mode.

L. Reports and Analytics
- Registration trends.
- Subscriber trends.
- Content popularity.
- Episode completion.
- Audio listening statistics.
- Revenue and refund reports.
- Export authorized reports to CSV.

M. Roles and Permissions
- Super Admin.
- Content Manager.
- Support Staff.
- Finance Manager.
- Other configurable roles.

Enforce permissions on the backend, not just in the Admin Panel interface. Record important administrative changes in an audit log.

## 13. REST API REQUIREMENTS

Create documented, versioned REST APIs for all mobile functionality.

Example endpoints:

Authentication:
- POST /api/v1/auth/send-otp
- POST /api/v1/auth/verify-otp
- POST /api/v1/auth/logout
- POST /api/v1/auth/logout-all

Profile:
- GET /api/v1/profile
- PUT /api/v1/profile
- POST /api/v1/profile/email/verify
- DELETE /api/v1/profile

Home and Discovery:
- GET /api/v1/home
- GET /api/v1/categories
- GET /api/v1/categories/{id}
- GET /api/v1/series
- GET /api/v1/series/{id}
- GET /api/v1/series/{id}/episodes
- GET /api/v1/videos/{id}
- GET /api/v1/audio
- GET /api/v1/audio/{id}
- GET /api/v1/search
- GET /api/v1/languages

Playback:
- POST /api/v1/playback/progress
- GET /api/v1/playback/continue-watching
- GET /api/v1/playback/continue-listening
- GET /api/v1/playback/history

Library:
- GET /api/v1/favorites
- POST /api/v1/favorites
- DELETE /api/v1/favorites/{id}

Subscriptions:
- GET /api/v1/plans
- GET /api/v1/subscription
- POST /api/v1/subscriptions/checkout
- POST /api/v1/subscriptions/cancel
- GET /api/v1/payments/history

Notifications:
- GET /api/v1/notifications
- POST /api/v1/devices/register
- DELETE /api/v1/devices/{id}

These are example route names. Adapt them to the final domain model and payment-provider requirements.

For every API:
- Use consistent JSON responses.
- Validate all inputs.
- Return appropriate HTTP status codes.
- Support pagination and filtering.
- Apply authentication and authorization middleware.
- Avoid leaking internal errors or sensitive fields.
- Document request and response examples.
- Add automated feature tests.
- Provide OpenAPI documentation.

## 14. DATABASE DESIGN

Design normalized, indexed database tables with foreign keys where appropriate.

At minimum consider:
- users
- user_devices
- otp_verifications
- supported_languages
- categories
- category_translations
- series
- series_translations
- seasons
- episodes
- episode_translations
- audio_albums
- audio_tracks
- audio_translations
- media_assets
- media_subtitles
- home_sections
- home_section_items
- plans
- plan_entitlements
- subscriptions
- subscription_events
- payment_transactions
- payment_webhook_events
- playback_progress
- playback_history
- favorites
- notifications
- notification_devices
- cms_pages
- admin_roles
- admin_permissions
- admin_audit_logs
- support_requests

Refine the schema as needed. Do not create redundant tables without a clear purpose.

Use decimal-safe monetary values, explicit currency codes, appropriate timestamps, unique constraints, and transaction-safe updates.

Support soft deletion only where it is appropriate. Use database transactions for subscription activation, payment processing, and other critical operations.

Create complete migrations, model relationships, factories, seeders, and indexes.

## 15. VIDEO AND AUDIO SECURITY

Design a secure media delivery workflow.

- Store media outside the public web root or in private object storage.
- Use authorized streaming endpoints or short-lived signed URLs.
- Verify access permissions before granting protected media access.
- Use HLS streaming and transcoding when appropriate.
- Keep original media and processed renditions separate.
- Configure upload size limits and accepted file types.
- Validate uploads and prevent executable file uploads.
- Avoid exposing storage credentials and private object URLs.
- Add CDN integration through configuration.
- Track failed uploads and processing jobs.
- Apply rate limits and sensible concurrency controls.

Recognize that signed URLs can be shared while valid and that ordinary streaming protections do not guarantee complete prevention of screen recording. If stronger protection is required, evaluate DRM-compatible services.

Do not claim DRM or piracy-proof protection unless it is actually implemented.

## 16. SEARCH AND DISCOVERY

Implement:
- Search by title, description, artist, category, and series.
- Language filters.
- Audio/video filters.
- Free/premium filters.
- Latest and popular sorting.
- Pagination.
- Recommended content.
- Recently played content.
- Related episodes.
- Search history only where appropriate and privacy-conscious.

Begin with efficient database search and indexes. Add a dedicated search service only when justified.

## 17. UI/UX DESIGN REQUIREMENTS

Create an original, premium devotional design.

Mobile app:
- Modern splash screen.
- Onboarding.
- OTP login.
- Home dashboard.
- Category browsing.
- Series detail.
- Episode listing.
- Audio player.
- Video player.
- Search.
- Favorites and library.
- Plans and trial screen.
- Profile and settings.

Admin Panel:
- Responsive sidebar and header.
- Dashboard analytics.
- Clean data tables.
- Advanced filters.
- Search, pagination, and bulk actions.
- Well-designed forms.
- Upload progress.
- Confirmation dialogs.
- Success and error notifications.
- Empty states.
- Loading states.
- Mobile-friendly layouts.

Provide light and dark theme support where appropriate.

Meet accessibility basics, including readable contrast, accessible controls, scalable text, and proper error messages.

Do not use fake statistics, fake payment success, dead buttons, or decorative controls that do nothing.

## 18. PERFORMANCE AND RELIABILITY

Implement:
- Pagination for large datasets.
- Eager loading to avoid N+1 queries.
- Appropriate database indexes.
- Caching for public content and configuration.
- Queue-based notifications and media processing.
- Efficient image resizing and thumbnails.
- Network timeout and retry handling.
- Graceful playback error states.
- Monitoring and structured logs.
- Database backup guidance.
- Health-check endpoints.
- Configurable rate limits.

Do not cache personalized subscription or authorization decisions in a way that allows users to access premium content after their access expires.

## 19. TESTING AND QUALITY ASSURANCE

Create automated tests for:
- OTP sending and verification.
- Login and logout.
- Rate limiting.
- Profile updates.
- Category and episode management.
- Audio and video access.
- Premium entitlement checks.
- Trial eligibility and expiry.
- Payment verification.
- Duplicate webhook handling.
- Subscription cancellation.
- Admin roles and permissions.
- Localization.
- Playback progress.
- Account deletion.

Include mobile widget tests and integration tests for critical flows.

Test edge cases such as expired tokens, unavailable media, network failures, duplicate payment callbacks, and users attempting to access premium content without an active entitlement.

Do not mark a feature as completed unless it has been implemented and appropriately tested.

## 20. DEPLOYMENT AND DOCUMENTATION

Provide:
- Complete source code.
- Database migrations.
- Development seed data.
- Environment variable example file without real secrets.
- Laravel installation instructions.
- Flutter setup instructions.
- Android build instructions.
- iOS build instructions.
- Production server requirements.
- Queue worker and scheduler setup.
- HTTPS configuration guidance.
- Private media storage configuration.
- SMS provider configuration.
- Payment provider configuration.
- Database backup and recovery guidance.
- API documentation.
- Admin Panel usage guide.
- Troubleshooting guide.
- Test execution instructions.

Document all external services that require accounts, credentials, paid plans, or additional configuration.

Never invent API credentials or pretend a third-party service has been connected when it has not.

## 21. IMPLEMENTATION WORKFLOW

Follow these phases in order.

Phase 1: Repository inspection, architecture, requirements, and database design.

Phase 2: Laravel project setup, database migrations, models, authentication, OTP, and authorization.

Phase 3: Admin Panel, user management, categories, series, seasons, episodes, audio, media library, and multilingual content.

Phase 4: REST APIs, API resources, validation, authentication middleware, and API documentation.

Phase 5: Flutter application, navigation, authentication screens, home screen, browsing, audio player, and video player.

Phase 6: Playback history, favorites, profile, language settings, and notifications.

Phase 7: Plans, free trials, subscription entitlements, payment integration, cancellation, and expiry handling.

Phase 8: Security testing, automated tests, performance improvements, and bug fixing.

Phase 9: Deployment documentation, production configuration, final testing, and release preparation.

After each phase:
1. Summarize what was implemented.
2. List files created or modified.
3. Run relevant tests and checks.
4. Fix failures before proceeding.
5. Identify external configuration still required.
6. Keep the application runnable.

Do not stop after creating the plan, migrations, or initial UI. Continue implementing the project in the available workspace.

If the project is too large for one execution, work incrementally and preserve a clear implementation checklist.

## 22. FINAL ACCEPTANCE CRITERIA

The project is acceptable only when:

- A user can register and log in through verified OTP.
- The user can browse categories, series, videos, and audio.
- Episodes can be created and managed through the Admin Panel.
- The user can play media and resume from saved progress.
- The user can update country, gender preference, and email.
- Multiple interface and content languages work correctly.
- Administrators can configure trial and paid plans.
- Trial eligibility and subscription expiry are enforced server-side.
- Protected content is inaccessible without the appropriate entitlement.
- Payments are verified through the configured provider.
- Admin roles and permissions are enforced.
- API documentation and automated tests are available.
- Deployment and configuration instructions are complete.
- All critical user journeys work without mock data or placeholder actions.

Start by inspecting the current workspace. Then provide a concise architecture plan, identify any necessary project decisions, and immediately begin implementing the first phase.

Prioritize a functional, secure, maintainable product over superficial visual completeness.
