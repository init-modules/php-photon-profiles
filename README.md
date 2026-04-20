# init/website-builder-profiles

Profile, branch, revision, and activation domain for init/website-builder.

> Deprecated: profile versioning now lives in `init/website-builder` under
> `Init\WebsiteBuilder\Profiles`. Keep this package only for legacy consumers
> that still reference the standalone `Init\WebsiteBuilderProfiles` namespace.
> New integrations should depend on `init/website-builder` directly.

## Назначение

init/website-builder-profiles — Laravel/Composer package; Website Builder integration or runtime layer. Пакет подключается как отдельный Composer-модуль и держит свою область ответственности внутри namespace <code>Init\WebsiteBuilderProfiles\</code>.

- Этот пакет находится в слое Website Builder. Доменная логика должна оставаться в базовых пакетах, а здесь должны быть только адаптеры, настройки страниц, runtime-провайдеры или UI-kit для конструктора.

## Установка

~~~bash
composer require init/website-builder-profiles
~~~

После установки выполните миграции и сидеры в host-приложении, если пакет содержит database-артефакты.

## Интеграция

Laravel service provider автообнаружения: <code>Init\WebsiteBuilderProfiles\RootServiceProvider</code>.

PSR-4 namespace:
- <code>Init\WebsiteBuilderProfiles\</code>

Конфиги пакета:
- <code>website-builder-profiles.php</code>

Маршруты пакета:
- <code>api.php</code>

## Состав пакета

- **Data**: <code>Data/WebsiteProfileSource.php</code>, <code>Data/WebsiteProfileWorkspace.php</code>
- **Exceptions**: <code>Exceptions/LockedProfileBranchException.php</code>, <code>Exceptions/ProfileBranchAlreadyExistsException.php</code>, <code>Exceptions/ProfileBranchDirectWritesForbiddenException.php</code>, <code>Exceptions/ProfileBranchHeadMismatchException.php</code>, <code>Exceptions/ProfileRevisionReadonlyException.php</code>, <code>Exceptions/ProfileWorkspaceNotFoundException.php</code>
- **Http**: <code>Http/Controllers/ActivateWebsiteProfileController.php</code>, <code>Http/Controllers/ApplyWebsiteProfileMergeController.php</code>, <code>Http/Controllers/CreateWebsiteProfileBranchController.php</code>, <code>Http/Controllers/CreateWebsiteProfileController.php</code>, <code>Http/Controllers/PreviewWebsiteProfileMergeController.php</code>, <code>Http/Controllers/ResolveWebsiteProfileWorkspaceController.php</code>, <code>Http/Controllers/UpdateWebsiteProfileMainLockController.php</code>, <code>Http/Support/InteractsWithWebsiteProfileHttp.php</code>
- **Models**: <code>Models/WebsiteProfile.php</code>, <code>Models/WebsiteProfileActivation.php</code>, <code>Models/WebsiteProfileAudit.php</code>, <code>Models/WebsiteProfileBranch.php</code>, <code>Models/WebsiteProfileRevision.php</code>
- **Root**: <code>RootServiceProvider.php</code>
- **Services**: <code>Services/LegacyWebsiteBuilderProfileImporter.php</code>, <code>Services/WebsiteProfileManager.php</code>
- **Support**: <code>Support/WebsiteProfileTree.php</code>
- **Versioning**: <code>Versioning/Contracts/VersionStore.php</code>, <code>Versioning/DatabaseVersionStore.php</code>, <code>Versioning/WebsiteProfileVersionedRepositoryHydrator.php</code>

## Основные точки расширения

Models:
- <code>Models/WebsiteProfile.php</code>
- <code>Models/WebsiteProfileActivation.php</code>
- <code>Models/WebsiteProfileAudit.php</code>
- <code>Models/WebsiteProfileBranch.php</code>
- <code>Models/WebsiteProfileRevision.php</code>

Services:
- <code>Services/LegacyWebsiteBuilderProfileImporter.php</code>
- <code>Services/WebsiteProfileManager.php</code>

## Данные

Миграции:
- <code>2026_04_11_000000_create_website_builder_profiles_table.php</code>
- <code>2026_04_11_000001_create_website_builder_profile_branches_table.php</code>
- <code>2026_04_11_000002_create_website_builder_profile_revisions_table.php</code>
- <code>2026_04_11_000003_create_website_builder_profile_activations_table.php</code>
- <code>2026_04_11_000004_create_website_builder_profile_audits_table.php</code>

Сидеры не обнаружены.

## Зависимости

Внутренние пакеты Init:
- <code>init/versioned-state dev-main || ^1.0</code>
- <code>init/website-builder dev-main || ^1.0</code>

Внешние runtime-зависимости:
- <code>spatie/laravel-package-tools ^1.16</code>

## Разработка

- держите публичные контракты и DTO в <code>src/Contracts</code>, <code>src/Data</code> или ближайших существующих каталогах;
- регистрируйте Laravel bindings, migrations, routes, commands и Filament plugins через <code>RootServiceProvider</code>;
- если пакет является интеграционным слоем, не переносите в него базовую доменную модель;
- перед релизом проверьте autoload и минимальный сценарий подключения из host-приложения.
