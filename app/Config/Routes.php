<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('products', 'Home::products');
$routes->get('products/(:num)', 'Home::category/$1');
$routes->get('product/(:num)', 'Home::product/$1');
$routes->get('product/(:num)/download/(:segment)', 'Home::downloadDocument/$1/$2', ['filter' => 'userauth']);
$routes->get('documentation', 'Home::documentation');
$routes->get('product/(:num)/documentation/(:num)', 'Home::categoryDocumentation/$1/$2');
$routes->get('product/(:num)/documentation/(:num)/(:segment)', 'Home::categoryDocumentation/$1/$2/$3');
$routes->get('documentation/download/(:num)', 'Home::downloadDocumentAsset/$1', ['filter' => 'userauth']);
$routes->get('documentation/view/(:num)', 'Home::viewDocumentAsset/$1', ['filter' => 'userauth']);
$routes->get('documentation/category/(:num)', 'Home::wikiCategory/$1');
$routes->get('documentation/category/(:segment)', 'Home::wikiCategory/$1');
$routes->get('search', 'Home::search');
$routes->get('user-guide', 'Home::wikiCategory/1');
$routes->get('integration-guides', 'Home::wikiCategory/2');
$routes->get('api-reference', 'Home::apiReference');
$routes->get('resources/api-reference', 'Home::apiReference');
$routes->get('release-notes', 'Home::releaseNotes');
$routes->get('resources/release-notes', 'Home::releaseNotes');
$routes->get('downloads', 'Home::downloads');
$routes->get('resources/downloads', 'Home::downloads');
$routes->get('troubleshooting', 'Home::wikiCategory/9');
$routes->get('faq', 'Home::wikiCategory/10');
$routes->get('resources/(:segment)', 'Home::resourceHub/$1');

$routes->get('register', 'Registration::create');
$routes->post('register', 'Registration::store');
$routes->get('register/verify', 'Registration::verify');
$routes->post('register/verify', 'Registration::confirmOtp');
$routes->post('register/resend-otp', 'Registration::resendOtp');
$routes->get('register/pending', 'Registration::pending');
$routes->get('login', 'UserAuth::login');
$routes->post('login', 'UserAuth::authenticate');
$routes->get('login/verify', 'UserAuth::verifyOtp');
$routes->post('login/verify', 'UserAuth::confirmOtp');
$routes->post('login/resend-otp', 'UserAuth::resendOtp');
$routes->match(['get', 'post'], 'logout', 'UserAuth::logout');
$routes->get('forgot-password', 'UserAuth::forgotPassword');
$routes->post('forgot-password', 'UserAuth::sendResetLink');
$routes->get('reset-password', 'UserAuth::resetPassword');
$routes->get('reset-password/(:segment)', 'UserAuth::resetPassword/$1');
$routes->post('reset-password', 'UserAuth::updatePassword');
$routes->get('admin', 'AdminAuth::index');
$routes->get('admin/dashboard', 'AdminDashboard::index', ['filter' => 'adminauth']);
$routes->get('admin/login', 'AdminAuth::login');
$routes->post('admin/login', 'AdminAuth::authenticate');
$routes->match(['get', 'post'], 'admin/logout', 'AdminAuth::logout', ['filter' => 'adminauth']);
$routes->get('admin/users', 'AdminUsers::index', ['filter' => 'adminauth']);
$routes->get('admin/release-notes', 'AdminDocumentation::releaseNotesRedirect', ['filter' => 'adminauth']);
$routes->post('admin/users/approve', 'AdminUsers::approve', ['filter' => 'adminauth']);
$routes->post('admin/users/reject', 'AdminUsers::reject', ['filter' => 'adminauth']);
$routes->post('admin/users/toggle-status', 'AdminUsers::toggleStatus', ['filter' => 'adminauth']);

// Direct Modernized Admin Routes
$routes->get('admin/products', 'AdminDocumentation::index', ['filter' => 'adminauth']);
$routes->get('admin/wiki', 'AdminDocumentation::index', ['filter' => 'adminauth']);
$routes->get('admin/content', 'AdminDocumentation::index', ['filter' => 'adminauth']);
$routes->get('admin/documents', 'AdminDocumentation::index', ['filter' => 'adminauth']);
$routes->get('admin/categories', 'AdminDocumentation::index', ['filter' => 'adminauth']);
$routes->get('admin/subcategories', 'AdminDocumentation::index', ['filter' => 'adminauth']);

$routes->group('admin/documentation', ['filter' => 'adminauth'], static function ($routes) {
    $routes->get('/', 'AdminDocumentation::index');
    $routes->get('api-categories', 'AdminDocumentation::apiCategories');
    $routes->get('api-subcategories', 'AdminDocumentation::apiSubcategories');
    $routes->get('api/categories', 'AdminDocumentation::apiCategories');
    $routes->get('api/subcategories', 'AdminDocumentation::apiSubcategories');
    $routes->get('api/category/(:num)', 'AdminDocumentation::apiCategory/$1');
    $routes->get('api/subcategory/(:num)', 'AdminDocumentation::apiSubcategory/$1');
    $routes->post('category/save', 'AdminDocumentation::saveCategory');
    $routes->post('save-category', 'AdminDocumentation::saveCategory');
    $routes->post('category/delete', 'AdminDocumentation::deleteCategory');
    $routes->post('delete-category', 'AdminDocumentation::deleteCategory');
    $routes->post('category/toggle-status', 'AdminDocumentation::toggleCategoryStatus');
    $routes->post('toggle-category-status', 'AdminDocumentation::toggleCategoryStatus');
    $routes->post('category/reassign', 'AdminDocumentation::reassignCategory');
    $routes->get('api/category/(:num)/subcategories', 'AdminDocumentation::apiCategorySubcategories/$1');
    $routes->post('subcategory/save', 'AdminDocumentation::saveSubcategory');
    $routes->post('save-subcategory', 'AdminDocumentation::saveSubcategory');
    $routes->post('subcategory/delete', 'AdminDocumentation::deleteSubcategory');
    $routes->post('delete-subcategory', 'AdminDocumentation::deleteSubcategory');
    $routes->post('subcategory/toggle-status', 'AdminDocumentation::toggleSubcategoryStatus');
    $routes->post('toggle-subcategory-status', 'AdminDocumentation::toggleSubcategoryStatus');
    $routes->post('subcategory/reassign', 'AdminDocumentation::reassignSubcategory');
    $routes->get('api/subcategory/(:num)/articles', 'AdminDocumentation::apiSubcategoryArticles/$1');
    $routes->post('content/save', 'AdminDocumentation::saveContent');
    $routes->post('save-content', 'AdminDocumentation::saveContent');
    $routes->post('content/save-multi', 'AdminDocumentation::saveMultiContent');
    $routes->post('save-multi-content', 'AdminDocumentation::saveMultiContent');
    $routes->get('api/article-images', 'AdminDocumentation::apiArticleImages');
    $routes->post('content/delete', 'AdminDocumentation::deleteContent');
    $routes->post('delete-content', 'AdminDocumentation::deleteContent');
    $routes->post('document/save', 'AdminDocumentation::saveDocument');
    $routes->post('save-document', 'AdminDocumentation::saveDocument');
    $routes->post('document/delete', 'AdminDocumentation::deleteDocument');
    $routes->post('delete-document', 'AdminDocumentation::deleteDocument');
    $routes->post('document/toggle-status', 'AdminDocumentation::toggleDocumentStatus');
    $routes->post('toggle-document-status', 'AdminDocumentation::toggleDocumentStatus');
    $routes->get('api/document/(:num)', 'AdminDocumentation::apiDocument/$1');
    $routes->get('api/documents', 'AdminDocumentation::apiDocuments');
    $routes->post('documents/bulk-upload', 'AdminDocumentation::bulkUploadDocuments');
    $routes->post('bulk-upload-documents', 'AdminDocumentation::bulkUploadDocuments');

    // Product Management Endpoints
    $routes->post('product/save', 'AdminDocumentation::saveProduct');
    $routes->post('save-product', 'AdminDocumentation::saveProduct');
    $routes->post('product/delete', 'AdminDocumentation::deleteProduct');
    $routes->post('delete-product', 'AdminDocumentation::deleteProduct');
    $routes->post('product/toggle-status', 'AdminDocumentation::toggleProductStatus');
    $routes->post('toggle-product-status', 'AdminDocumentation::toggleProductStatus');
    $routes->get('api/product/(:num)', 'AdminDocumentation::apiProduct/$1');
    $routes->get('api/product/(:num)/documents', 'AdminDocumentation::apiProductDocuments/$1');
    $routes->get('api/csrf', 'AdminDocumentation::apiCsrf');
    $routes->get('bulk-import/template', 'AdminDocumentation::downloadCsvTemplate');
    $routes->get('download-template', 'AdminDocumentation::downloadCsvTemplate');
    $routes->post('bulk-import/preview', 'AdminDocumentation::previewCsv');
    $routes->post('preview-csv', 'AdminDocumentation::previewCsv');
    $routes->post('bulk-import/execute', 'AdminDocumentation::executeCsvImport');
    $routes->post('execute-csv', 'AdminDocumentation::executeCsvImport');
    $routes->post('bulk-import/clear', 'AdminDocumentation::clearCsvPreview');

    // CMS Article Manager Endpoints
    $routes->get('api/articles', 'AdminDocumentation::apiArticles');
    $routes->get('api/grouped-articles', 'AdminDocumentation::apiGroupedArticles');
    $routes->get('api-grouped-articles', 'AdminDocumentation::apiGroupedArticles');
    $routes->get('api/group-details', 'AdminDocumentation::apiGroupDetails');
    $routes->get('api-group-details', 'AdminDocumentation::apiGroupDetails');
    $routes->get('api/article/(:num)', 'AdminDocumentation::apiArticle/$1');
    $routes->post('duplicate', 'AdminDocumentation::duplicateContent');
    $routes->post('content/duplicate', 'AdminDocumentation::duplicateContent');
    $routes->post('duplicate-content', 'AdminDocumentation::duplicateContent');
    $routes->post('content/toggle-status', 'AdminDocumentation::toggleContentStatus');
    $routes->post('toggle-status', 'AdminDocumentation::toggleContentStatus');
    $routes->post('content/update-order', 'AdminDocumentation::updateSortOrder');
    $routes->post('update-sort-order', 'AdminDocumentation::updateSortOrder');
    $routes->get('api/preview/(:num)', 'AdminDocumentation::previewArticle/$1');
    $routes->post('preview-draft', 'AdminDocumentation::previewDraft');

    // Media & Image Upload Endpoints (Articles, Products, Product Categories)
    $routes->post('upload/article-image', 'AdminDocumentation::uploadArticleImage');
    $routes->post('upload-article-image', 'AdminDocumentation::uploadArticleImage');
    $routes->post('upload/product-image', 'AdminDocumentation::uploadProductImage');
    $routes->post('upload-product-image', 'AdminDocumentation::uploadProductImage');
    $routes->post('upload/category-image', 'AdminDocumentation::uploadCategoryImage');
    $routes->post('upload-category-image', 'AdminDocumentation::uploadCategoryImage');

    // Release Notes Management Endpoints
    $routes->post('release-note/save', 'AdminDocumentation::saveReleaseNote');
    $routes->post('release-note/delete', 'AdminDocumentation::deleteReleaseNote');
    $routes->post('release-note/toggle-status', 'AdminDocumentation::toggleReleaseNoteStatus');
    $routes->get('api/release-note/(:num)', 'AdminDocumentation::apiReleaseNote/$1');
});

