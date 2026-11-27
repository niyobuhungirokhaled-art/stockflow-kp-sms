import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_en.dart';
import 'app_localizations_sw.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations? of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations);
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('en'),
    Locale('sw')
  ];

  /// No description provided for @registerBusiness.
  ///
  /// In en, this message translates to:
  /// **'Register Business'**
  String get registerBusiness;

  /// No description provided for @stepBusinessDetails.
  ///
  /// In en, this message translates to:
  /// **'Business Details'**
  String get stepBusinessDetails;

  /// No description provided for @stepContactInfo.
  ///
  /// In en, this message translates to:
  /// **'Contact Info'**
  String get stepContactInfo;

  /// No description provided for @stepAccountCredentials.
  ///
  /// In en, this message translates to:
  /// **'Account Credentials'**
  String get stepAccountCredentials;

  /// No description provided for @stepSecurityDetails.
  ///
  /// In en, this message translates to:
  /// **'Security Details'**
  String get stepSecurityDetails;

  /// No description provided for @businessDetailsTitle.
  ///
  /// In en, this message translates to:
  /// **'Business Details'**
  String get businessDetailsTitle;

  /// No description provided for @businessNameLabel.
  ///
  /// In en, this message translates to:
  /// **'Business Name'**
  String get businessNameLabel;

  /// No description provided for @businessNameHint.
  ///
  /// In en, this message translates to:
  /// **'Enter business name'**
  String get businessNameHint;

  /// No description provided for @businessCategoryLabel.
  ///
  /// In en, this message translates to:
  /// **'Business Category'**
  String get businessCategoryLabel;

  /// No description provided for @businessCategoryHint.
  ///
  /// In en, this message translates to:
  /// **'Select category'**
  String get businessCategoryHint;

  /// No description provided for @businessTypeLabel.
  ///
  /// In en, this message translates to:
  /// **'Business Type'**
  String get businessTypeLabel;

  /// No description provided for @typeRetail.
  ///
  /// In en, this message translates to:
  /// **'Retail'**
  String get typeRetail;

  /// No description provided for @typeWholesale.
  ///
  /// In en, this message translates to:
  /// **'Wholesale'**
  String get typeWholesale;

  /// No description provided for @typeFoodBar.
  ///
  /// In en, this message translates to:
  /// **'Food/Bar'**
  String get typeFoodBar;

  /// No description provided for @typeOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get typeOther;

  /// No description provided for @selectBusinessCategoryTitle.
  ///
  /// In en, this message translates to:
  /// **'Select Business Category'**
  String get selectBusinessCategoryTitle;

  /// No description provided for @selectBusinessCategorySubtitle.
  ///
  /// In en, this message translates to:
  /// **'Choose the category that best describes your business'**
  String get selectBusinessCategorySubtitle;

  /// No description provided for @loadingCategories.
  ///
  /// In en, this message translates to:
  /// **'Loading categories...'**
  String get loadingCategories;

  /// No description provided for @selectCategoryError.
  ///
  /// In en, this message translates to:
  /// **'Please select a business category.'**
  String get selectCategoryError;

  /// No description provided for @contactInfoTitle.
  ///
  /// In en, this message translates to:
  /// **'Contact Information'**
  String get contactInfoTitle;

  /// No description provided for @phoneNumberLabel.
  ///
  /// In en, this message translates to:
  /// **'Phone Number'**
  String get phoneNumberLabel;

  /// No description provided for @businessLocationLabel.
  ///
  /// In en, this message translates to:
  /// **'Business Location'**
  String get businessLocationLabel;

  /// No description provided for @businessLocationHint.
  ///
  /// In en, this message translates to:
  /// **'City or region'**
  String get businessLocationHint;

  /// No description provided for @accountDetailsTitle.
  ///
  /// In en, this message translates to:
  /// **'Account Holder Details'**
  String get accountDetailsTitle;

  /// No description provided for @fullNameLabel.
  ///
  /// In en, this message translates to:
  /// **'Full Name'**
  String get fullNameLabel;

  /// No description provided for @fullNameHint.
  ///
  /// In en, this message translates to:
  /// **'Enter your full name'**
  String get fullNameHint;

  /// No description provided for @emailAddressLabel.
  ///
  /// In en, this message translates to:
  /// **'Email Address'**
  String get emailAddressLabel;

  /// No description provided for @emailAddressHint.
  ///
  /// In en, this message translates to:
  /// **'name@company.com'**
  String get emailAddressHint;

  /// No description provided for @securityTitle.
  ///
  /// In en, this message translates to:
  /// **'Secure Your Account'**
  String get securityTitle;

  /// No description provided for @passwordLabel.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get passwordLabel;

  /// No description provided for @confirmPasswordLabel.
  ///
  /// In en, this message translates to:
  /// **'Confirm Password'**
  String get confirmPasswordLabel;

  /// No description provided for @passwordsDoNotMatch.
  ///
  /// In en, this message translates to:
  /// **'Passwords do not match.'**
  String get passwordsDoNotMatch;

  /// No description provided for @buttonBack.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get buttonBack;

  /// No description provided for @buttonContinue.
  ///
  /// In en, this message translates to:
  /// **'Continue'**
  String get buttonContinue;

  /// No description provided for @buttonCreateAccount.
  ///
  /// In en, this message translates to:
  /// **'Create Account'**
  String get buttonCreateAccount;

  /// No description provided for @registrationSuccessful.
  ///
  /// In en, this message translates to:
  /// **'Registration successful! Session saved locally.'**
  String get registrationSuccessful;

  /// No description provided for @moreTitle.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get moreTitle;

  /// No description provided for @businessOwnerRole.
  ///
  /// In en, this message translates to:
  /// **'Business Owner'**
  String get businessOwnerRole;

  /// No description provided for @mainBranch.
  ///
  /// In en, this message translates to:
  /// **'Main Branch'**
  String get mainBranch;

  /// No description provided for @currentPlan.
  ///
  /// In en, this message translates to:
  /// **'Current Plan'**
  String get currentPlan;

  /// No description provided for @premiumPlan.
  ///
  /// In en, this message translates to:
  /// **'Premium Plan'**
  String get premiumPlan;

  /// No description provided for @planActiveStatus.
  ///
  /// In en, this message translates to:
  /// **'Your plan is active and up to date.'**
  String get planActiveStatus;

  /// No description provided for @viewPlan.
  ///
  /// In en, this message translates to:
  /// **'View Plan'**
  String get viewPlan;

  /// No description provided for @businessManagement.
  ///
  /// In en, this message translates to:
  /// **'Business Management'**
  String get businessManagement;

  /// No description provided for @businessProfile.
  ///
  /// In en, this message translates to:
  /// **'Business Profile'**
  String get businessProfile;

  /// No description provided for @businessProfileDesc.
  ///
  /// In en, this message translates to:
  /// **'View and update your business information'**
  String get businessProfileDesc;

  /// No description provided for @usersAndRoles.
  ///
  /// In en, this message translates to:
  /// **'Users & Roles'**
  String get usersAndRoles;

  /// No description provided for @usersAndRolesDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage users and their permissions'**
  String get usersAndRolesDesc;

  /// No description provided for @branches.
  ///
  /// In en, this message translates to:
  /// **'Branches'**
  String get branches;

  /// No description provided for @branchesDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage all your business branches'**
  String get branchesDesc;

  /// No description provided for @integrations.
  ///
  /// In en, this message translates to:
  /// **'Integrations'**
  String get integrations;

  /// No description provided for @integrationsDesc.
  ///
  /// In en, this message translates to:
  /// **'Connect with third-party services'**
  String get integrationsDesc;

  /// No description provided for @customFields.
  ///
  /// In en, this message translates to:
  /// **'Custom Fields'**
  String get customFields;

  /// No description provided for @customFieldsDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage your custom fields'**
  String get customFieldsDesc;

  /// No description provided for @settings.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get settings;

  /// No description provided for @settingsDesc.
  ///
  /// In en, this message translates to:
  /// **'General app settings and preferences'**
  String get settingsDesc;

  /// No description provided for @subscriptionAndBilling.
  ///
  /// In en, this message translates to:
  /// **'Subscription & Billing'**
  String get subscriptionAndBilling;

  /// No description provided for @subscriptionPlan.
  ///
  /// In en, this message translates to:
  /// **'Subscription Plan'**
  String get subscriptionPlan;

  /// No description provided for @subscriptionPlanDesc.
  ///
  /// In en, this message translates to:
  /// **'View your current plan and features'**
  String get subscriptionPlanDesc;

  /// No description provided for @billingAndInvoices.
  ///
  /// In en, this message translates to:
  /// **'Billing & Invoices'**
  String get billingAndInvoices;

  /// No description provided for @billingAndInvoicesDesc.
  ///
  /// In en, this message translates to:
  /// **'View invoices and payment history'**
  String get billingAndInvoicesDesc;

  /// No description provided for @paymentMethods.
  ///
  /// In en, this message translates to:
  /// **'Payment Methods'**
  String get paymentMethods;

  /// No description provided for @paymentMethodsDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage your payment methods'**
  String get paymentMethodsDesc;

  /// No description provided for @usageAndLimits.
  ///
  /// In en, this message translates to:
  /// **'Usage & Limits'**
  String get usageAndLimits;

  /// No description provided for @usageAndLimitsDesc.
  ///
  /// In en, this message translates to:
  /// **'Track your usage and limits'**
  String get usageAndLimitsDesc;

  /// No description provided for @supportAndOthers.
  ///
  /// In en, this message translates to:
  /// **'Support & Others'**
  String get supportAndOthers;

  /// No description provided for @helpAndSupport.
  ///
  /// In en, this message translates to:
  /// **'Help & Support'**
  String get helpAndSupport;

  /// No description provided for @helpAndSupportDesc.
  ///
  /// In en, this message translates to:
  /// **'Get help and contact support team'**
  String get helpAndSupportDesc;

  /// No description provided for @appTour.
  ///
  /// In en, this message translates to:
  /// **'App Tour'**
  String get appTour;

  /// No description provided for @appTourDesc.
  ///
  /// In en, this message translates to:
  /// **'Learn how to use StockFlow KP'**
  String get appTourDesc;

  /// No description provided for @whatsNew.
  ///
  /// In en, this message translates to:
  /// **'What\'s New'**
  String get whatsNew;

  /// No description provided for @whatsNewDesc.
  ///
  /// In en, this message translates to:
  /// **'See the latest updates and features'**
  String get whatsNewDesc;

  /// No description provided for @shareApp.
  ///
  /// In en, this message translates to:
  /// **'Share StockFlow KP'**
  String get shareApp;

  /// No description provided for @shareAppDesc.
  ///
  /// In en, this message translates to:
  /// **'Invite others and grow your business'**
  String get shareAppDesc;

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Logout'**
  String get logout;

  /// No description provided for @logoutDesc.
  ///
  /// In en, this message translates to:
  /// **'Sign out from your account'**
  String get logoutDesc;

  /// No description provided for @logoutConfirmMsg.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to log out?'**
  String get logoutConfirmMsg;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @close.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get close;

  /// No description provided for @editBusinessProfileTitle.
  ///
  /// In en, this message translates to:
  /// **'Edit Business Profile'**
  String get editBusinessProfileTitle;

  /// No description provided for @editBusinessName.
  ///
  /// In en, this message translates to:
  /// **'Business Name'**
  String get editBusinessName;

  /// No description provided for @editBusinessEmail.
  ///
  /// In en, this message translates to:
  /// **'Business Email'**
  String get editBusinessEmail;

  /// No description provided for @editCurrency.
  ///
  /// In en, this message translates to:
  /// **'Currency'**
  String get editCurrency;

  /// No description provided for @saveChanges.
  ///
  /// In en, this message translates to:
  /// **'Save Changes'**
  String get saveChanges;

  /// No description provided for @profileUpdatedSuccess.
  ///
  /// In en, this message translates to:
  /// **'Business Profile updated successfully!'**
  String get profileUpdatedSuccess;

  /// No description provided for @profileUpdateFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed to update profile'**
  String get profileUpdateFailed;

  /// No description provided for @businessInfoNotFound.
  ///
  /// In en, this message translates to:
  /// **'Business information not found locally'**
  String get businessInfoNotFound;

  /// No description provided for @name.
  ///
  /// In en, this message translates to:
  /// **'Name'**
  String get name;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @role.
  ///
  /// In en, this message translates to:
  /// **'Role'**
  String get role;

  /// No description provided for @businessId.
  ///
  /// In en, this message translates to:
  /// **'Business ID'**
  String get businessId;

  /// No description provided for @branchId.
  ///
  /// In en, this message translates to:
  /// **'Branch ID'**
  String get branchId;

  /// No description provided for @failedToLoadStaff.
  ///
  /// In en, this message translates to:
  /// **'Failed to load staff: '**
  String get failedToLoadStaff;

  /// No description provided for @deleteUser.
  ///
  /// In en, this message translates to:
  /// **'Delete User'**
  String get deleteUser;

  /// No description provided for @deleteUserConfirm.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to remove this user? This action cannot be undone.'**
  String get deleteUserConfirm;

  /// No description provided for @delete.
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get delete;

  /// No description provided for @unknownError.
  ///
  /// In en, this message translates to:
  /// **'Unknown Error'**
  String get unknownError;

  /// No description provided for @planLimitReachedPrefix.
  ///
  /// In en, this message translates to:
  /// **'Plan limit reached. You can only have '**
  String get planLimitReachedPrefix;

  /// No description provided for @planLimitReachedSuffix.
  ///
  /// In en, this message translates to:
  /// **' staff members.'**
  String get planLimitReachedSuffix;

  /// No description provided for @addNewUser.
  ///
  /// In en, this message translates to:
  /// **'Add New User'**
  String get addNewUser;

  /// No description provided for @fullName.
  ///
  /// In en, this message translates to:
  /// **'Full Name'**
  String get fullName;

  /// No description provided for @emailAddress.
  ///
  /// In en, this message translates to:
  /// **'Email Address'**
  String get emailAddress;

  /// No description provided for @phoneOptional.
  ///
  /// In en, this message translates to:
  /// **'Phone (optional)'**
  String get phoneOptional;

  /// No description provided for @roleSeller.
  ///
  /// In en, this message translates to:
  /// **'Seller'**
  String get roleSeller;

  /// No description provided for @roleManager.
  ///
  /// In en, this message translates to:
  /// **'Manager'**
  String get roleManager;

  /// No description provided for @roleAccountant.
  ///
  /// In en, this message translates to:
  /// **'Accountant'**
  String get roleAccountant;

  /// No description provided for @roleStoreKeeper.
  ///
  /// In en, this message translates to:
  /// **'Store Keeper'**
  String get roleStoreKeeper;

  /// No description provided for @roleTechnician.
  ///
  /// In en, this message translates to:
  /// **'Technician'**
  String get roleTechnician;

  /// No description provided for @fillAllRequiredFields.
  ///
  /// In en, this message translates to:
  /// **'Please fill all required fields'**
  String get fillAllRequiredFields;

  /// No description provided for @addUser.
  ///
  /// In en, this message translates to:
  /// **'Add User'**
  String get addUser;

  /// No description provided for @editUserPermissions.
  ///
  /// In en, this message translates to:
  /// **'Edit User & Permissions'**
  String get editUserPermissions;

  /// No description provided for @personalInfo.
  ///
  /// In en, this message translates to:
  /// **'Personal Info'**
  String get personalInfo;

  /// No description provided for @statusLabel.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get statusLabel;

  /// No description provided for @statusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get statusActive;

  /// No description provided for @statusInactive.
  ///
  /// In en, this message translates to:
  /// **'Inactive'**
  String get statusInactive;

  /// No description provided for @newPasswordOptional.
  ///
  /// In en, this message translates to:
  /// **'New Password (Leave blank to keep current)'**
  String get newPasswordOptional;

  /// No description provided for @permissionsTitle.
  ///
  /// In en, this message translates to:
  /// **'Permissions'**
  String get permissionsTitle;

  /// No description provided for @selectAll.
  ///
  /// In en, this message translates to:
  /// **'Select All'**
  String get selectAll;

  /// No description provided for @nameAndEmailRequired.
  ///
  /// In en, this message translates to:
  /// **'Name and Email are required'**
  String get nameAndEmailRequired;

  /// No description provided for @usersTab.
  ///
  /// In en, this message translates to:
  /// **'Users'**
  String get usersTab;

  /// No description provided for @rolesTab.
  ///
  /// In en, this message translates to:
  /// **'Roles'**
  String get rolesTab;

  /// No description provided for @addRole.
  ///
  /// In en, this message translates to:
  /// **'Add Role'**
  String get addRole;

  /// No description provided for @searchUsersHint.
  ///
  /// In en, this message translates to:
  /// **'Search users...'**
  String get searchUsersHint;

  /// No description provided for @filterAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get filterAll;

  /// No description provided for @filterOwner.
  ///
  /// In en, this message translates to:
  /// **'Owner'**
  String get filterOwner;

  /// No description provided for @noUsersFound.
  ///
  /// In en, this message translates to:
  /// **'No users found'**
  String get noUsersFound;

  /// No description provided for @tryAdjustingSearch.
  ///
  /// In en, this message translates to:
  /// **'Try adjusting your search or filters.'**
  String get tryAdjustingSearch;

  /// No description provided for @viewPermissions.
  ///
  /// In en, this message translates to:
  /// **'View Permissions'**
  String get viewPermissions;

  /// No description provided for @grantedPermissions.
  ///
  /// In en, this message translates to:
  /// **'Granted Permissions:'**
  String get grantedPermissions;

  /// No description provided for @noPermissionsGranted.
  ///
  /// In en, this message translates to:
  /// **'No permissions granted'**
  String get noPermissionsGranted;

  /// No description provided for @userPermissionsTitle.
  ///
  /// In en, this message translates to:
  /// **'Permissions'**
  String get userPermissionsTitle;

  /// No description provided for @welcomeBack.
  ///
  /// In en, this message translates to:
  /// **'Welcome Back! 👋'**
  String get welcomeBack;

  /// No description provided for @signInToContinue.
  ///
  /// In en, this message translates to:
  /// **'Sign in to continue to your account'**
  String get signInToContinue;

  /// No description provided for @enterEmailHint.
  ///
  /// In en, this message translates to:
  /// **'Enter your email'**
  String get enterEmailHint;

  /// No description provided for @enterPasswordHint.
  ///
  /// In en, this message translates to:
  /// **'Enter your password'**
  String get enterPasswordHint;

  /// No description provided for @rememberMe.
  ///
  /// In en, this message translates to:
  /// **'Remember me'**
  String get rememberMe;

  /// No description provided for @forgotPassword.
  ///
  /// In en, this message translates to:
  /// **'Forgot Password?'**
  String get forgotPassword;

  /// No description provided for @signIn.
  ///
  /// In en, this message translates to:
  /// **'Sign In'**
  String get signIn;

  /// No description provided for @dontHaveAccount.
  ///
  /// In en, this message translates to:
  /// **'Don\'t have an account? '**
  String get dontHaveAccount;

  /// No description provided for @registerNow.
  ///
  /// In en, this message translates to:
  /// **'Register Now'**
  String get registerNow;

  /// No description provided for @bySigningInYouAgreeToOur.
  ///
  /// In en, this message translates to:
  /// **'By signing in, you agree to our\n'**
  String get bySigningInYouAgreeToOur;

  /// No description provided for @termsOfService.
  ///
  /// In en, this message translates to:
  /// **'Terms of Service'**
  String get termsOfService;

  /// No description provided for @andText.
  ///
  /// In en, this message translates to:
  /// **' and '**
  String get andText;

  /// No description provided for @privacyPolicy.
  ///
  /// In en, this message translates to:
  /// **'Privacy Policy'**
  String get privacyPolicy;

  /// No description provided for @manageYourBusinessSmarterFasterBetter.
  ///
  /// In en, this message translates to:
  /// **'Manage Your Business\nSmarter, Faster, Better.'**
  String get manageYourBusinessSmarterFasterBetter;

  /// No description provided for @realTimeInsightsTitle.
  ///
  /// In en, this message translates to:
  /// **'Real-time Insights'**
  String get realTimeInsightsTitle;

  /// No description provided for @realTimeInsightsDesc.
  ///
  /// In en, this message translates to:
  /// **'Track your business performance in real-time.'**
  String get realTimeInsightsDesc;

  /// No description provided for @inventoryManagementTitle.
  ///
  /// In en, this message translates to:
  /// **'Inventory Management'**
  String get inventoryManagementTitle;

  /// No description provided for @inventoryManagementDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage stock, orders and suppliers with ease.'**
  String get inventoryManagementDesc;

  /// No description provided for @secureReliableTitle.
  ///
  /// In en, this message translates to:
  /// **'Secure & Reliable'**
  String get secureReliableTitle;

  /// No description provided for @secureReliableDesc.
  ///
  /// In en, this message translates to:
  /// **'Your data is protected with top-level security.'**
  String get secureReliableDesc;

  /// No description provided for @languageEnglish.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get languageEnglish;

  /// No description provided for @languageSwahili.
  ///
  /// In en, this message translates to:
  /// **'Swahili'**
  String get languageSwahili;

  /// No description provided for @goodMorning.
  ///
  /// In en, this message translates to:
  /// **'Good Morning, {name}'**
  String goodMorning(String name);

  /// No description provided for @goodAfternoon.
  ///
  /// In en, this message translates to:
  /// **'Good Afternoon, {name}'**
  String goodAfternoon(String name);

  /// No description provided for @goodEvening.
  ///
  /// In en, this message translates to:
  /// **'Good Evening, {name}'**
  String goodEvening(String name);

  /// No description provided for @goodNight.
  ///
  /// In en, this message translates to:
  /// **'Good Night, {name}'**
  String goodNight(String name);

  /// No description provided for @everythingHealthy.
  ///
  /// In en, this message translates to:
  /// **'Everything looks healthy today.'**
  String get everythingHealthy;

  /// No description provided for @quickActions.
  ///
  /// In en, this message translates to:
  /// **'Quick Actions'**
  String get quickActions;

  /// No description provided for @editMenu.
  ///
  /// In en, this message translates to:
  /// **'Edit Menu'**
  String get editMenu;

  /// No description provided for @overviewStats.
  ///
  /// In en, this message translates to:
  /// **'Overview Stats'**
  String get overviewStats;

  /// No description provided for @salesPerformance.
  ///
  /// In en, this message translates to:
  /// **'Sales Performance'**
  String get salesPerformance;

  /// No description provided for @recentTransactions.
  ///
  /// In en, this message translates to:
  /// **'Recent Transactions'**
  String get recentTransactions;

  /// No description provided for @viewAll.
  ///
  /// In en, this message translates to:
  /// **'View All'**
  String get viewAll;

  /// No description provided for @noActionsEnabled.
  ///
  /// In en, this message translates to:
  /// **'No quick actions selected'**
  String get noActionsEnabled;

  /// No description provided for @noMetricsEnabled.
  ///
  /// In en, this message translates to:
  /// **'No metrics selected'**
  String get noMetricsEnabled;

  /// No description provided for @totalStock.
  ///
  /// In en, this message translates to:
  /// **'Total Stock Items'**
  String get totalStock;

  /// No description provided for @totalServices.
  ///
  /// In en, this message translates to:
  /// **'Total Services'**
  String get totalServices;

  /// No description provided for @serviceRecords.
  ///
  /// In en, this message translates to:
  /// **'Service Records'**
  String get serviceRecords;

  /// No description provided for @serviceCategories.
  ///
  /// In en, this message translates to:
  /// **'Service Categories'**
  String get serviceCategories;

  /// No description provided for @lowStockItems.
  ///
  /// In en, this message translates to:
  /// **'Low Stock'**
  String get lowStockItems;

  /// No description provided for @activeBranches.
  ///
  /// In en, this message translates to:
  /// **'Active Branches'**
  String get activeBranches;

  /// No description provided for @productCategories.
  ///
  /// In en, this message translates to:
  /// **'Product Categories'**
  String get productCategories;

  /// No description provided for @todaySales.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Sales'**
  String get todaySales;

  /// No description provided for @todayExpenses.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Expenses'**
  String get todayExpenses;

  /// No description provided for @todayProfit.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Profit'**
  String get todayProfit;

  /// No description provided for @newSale.
  ///
  /// In en, this message translates to:
  /// **'New Sale'**
  String get newSale;

  /// No description provided for @newItems.
  ///
  /// In en, this message translates to:
  /// **'New Items'**
  String get newItems;

  /// No description provided for @newService.
  ///
  /// In en, this message translates to:
  /// **'New Service'**
  String get newService;

  /// No description provided for @newPurchase.
  ///
  /// In en, this message translates to:
  /// **'New Purchase'**
  String get newPurchase;

  /// No description provided for @customers.
  ///
  /// In en, this message translates to:
  /// **'Customers'**
  String get customers;

  /// No description provided for @newExpense.
  ///
  /// In en, this message translates to:
  /// **'New Expense'**
  String get newExpense;

  /// No description provided for @stockTransfer.
  ///
  /// In en, this message translates to:
  /// **'Stock Transfer'**
  String get stockTransfer;

  /// No description provided for @customizeDashboardLayout.
  ///
  /// In en, this message translates to:
  /// **'Customize Dashboard Layout'**
  String get customizeDashboardLayout;

  /// No description provided for @resetToDefault.
  ///
  /// In en, this message translates to:
  /// **'Reset to Default'**
  String get resetToDefault;

  /// No description provided for @saveConfig.
  ///
  /// In en, this message translates to:
  /// **'Save Config'**
  String get saveConfig;

  /// No description provided for @actionsTab.
  ///
  /// In en, this message translates to:
  /// **'Actions'**
  String get actionsTab;

  /// No description provided for @metricsTab.
  ///
  /// In en, this message translates to:
  /// **'Metrics'**
  String get metricsTab;

  /// No description provided for @dashboardTitle.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get dashboardTitle;

  /// No description provided for @dragToOrderDesc.
  ///
  /// In en, this message translates to:
  /// **'Drag to order, check to show/hide'**
  String get dragToOrderDesc;

  /// No description provided for @saleCompleted.
  ///
  /// In en, this message translates to:
  /// **'Sale completed'**
  String get saleCompleted;

  /// No description provided for @expenseRecorded.
  ///
  /// In en, this message translates to:
  /// **'Expense recorded'**
  String get expenseRecorded;

  /// No description provided for @walkIn.
  ///
  /// In en, this message translates to:
  /// **'Walk-in'**
  String get walkIn;

  /// No description provided for @noRecentActivities.
  ///
  /// In en, this message translates to:
  /// **'No recent activities'**
  String get noRecentActivities;

  /// No description provided for @recentTransactionsHere.
  ///
  /// In en, this message translates to:
  /// **'Recent transactions will appear here'**
  String get recentTransactionsHere;

  /// No description provided for @thisMonth.
  ///
  /// In en, this message translates to:
  /// **'This Month'**
  String get thisMonth;

  /// No description provided for @vsYesterday.
  ///
  /// In en, this message translates to:
  /// **'vs yesterday'**
  String get vsYesterday;

  /// No description provided for @todaysJobs.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Jobs'**
  String get todaysJobs;

  /// No description provided for @todaysOrders.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Orders'**
  String get todaysOrders;

  /// No description provided for @avgJobValue.
  ///
  /// In en, this message translates to:
  /// **'Avg Job Value'**
  String get avgJobValue;

  /// No description provided for @avgOrderValue.
  ///
  /// In en, this message translates to:
  /// **'Avg Order Value'**
  String get avgOrderValue;

  /// No description provided for @thisWeek.
  ///
  /// In en, this message translates to:
  /// **'This Week'**
  String get thisWeek;

  /// No description provided for @lowStockWarningMsg.
  ///
  /// In en, this message translates to:
  /// **'Warning! Low stock items found.'**
  String get lowStockWarningMsg;

  /// No description provided for @inventoryHealthyMsg.
  ///
  /// In en, this message translates to:
  /// **'Great! Your inventory is healthy.'**
  String get inventoryHealthyMsg;

  /// No description provided for @healthy.
  ///
  /// In en, this message translates to:
  /// **'Healthy'**
  String get healthy;

  /// No description provided for @low.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get low;

  /// No description provided for @critical.
  ///
  /// In en, this message translates to:
  /// **'Critical'**
  String get critical;

  /// No description provided for @outOfStock.
  ///
  /// In en, this message translates to:
  /// **'Out of Stock'**
  String get outOfStock;

  /// No description provided for @navDashboard.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get navDashboard;

  /// No description provided for @navTransactions.
  ///
  /// In en, this message translates to:
  /// **'Transactions'**
  String get navTransactions;

  /// No description provided for @navInventory.
  ///
  /// In en, this message translates to:
  /// **'Inventory'**
  String get navInventory;

  /// No description provided for @navServiceJobs.
  ///
  /// In en, this message translates to:
  /// **'Service Jobs'**
  String get navServiceJobs;

  /// No description provided for @navReports.
  ///
  /// In en, this message translates to:
  /// **'Reports'**
  String get navReports;

  /// No description provided for @navMore.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get navMore;

  /// No description provided for @salesOverview.
  ///
  /// In en, this message translates to:
  /// **'Sales Overview'**
  String get salesOverview;

  /// No description provided for @inventoryHealth.
  ///
  /// In en, this message translates to:
  /// **'Inventory Health'**
  String get inventoryHealth;

  /// No description provided for @recentActivity.
  ///
  /// In en, this message translates to:
  /// **'Recent Activity'**
  String get recentActivity;

  /// No description provided for @layoutTab.
  ///
  /// In en, this message translates to:
  /// **'Layout'**
  String get layoutTab;

  /// No description provided for @sectionHero.
  ///
  /// In en, this message translates to:
  /// **'Revenue Card'**
  String get sectionHero;

  /// No description provided for @sectionActions.
  ///
  /// In en, this message translates to:
  /// **'Quick Actions'**
  String get sectionActions;

  /// No description provided for @sectionMetrics.
  ///
  /// In en, this message translates to:
  /// **'Metrics Grid'**
  String get sectionMetrics;

  /// No description provided for @sectionCharts.
  ///
  /// In en, this message translates to:
  /// **'Charts & Analytics'**
  String get sectionCharts;

  /// No description provided for @sectionActivity.
  ///
  /// In en, this message translates to:
  /// **'Recent Activity'**
  String get sectionActivity;

  /// No description provided for @customersDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage your customer base and details'**
  String get customersDesc;

  /// No description provided for @expenses.
  ///
  /// In en, this message translates to:
  /// **'Expenses'**
  String get expenses;

  /// No description provided for @expensesDesc.
  ///
  /// In en, this message translates to:
  /// **'Track and manage business expenses'**
  String get expensesDesc;

  /// No description provided for @services.
  ///
  /// In en, this message translates to:
  /// **'Services'**
  String get services;

  /// No description provided for @servicesDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage services and pricing'**
  String get servicesDesc;

  /// No description provided for @serviceRequests.
  ///
  /// In en, this message translates to:
  /// **'Service Requests'**
  String get serviceRequests;

  /// No description provided for @serviceRequestsDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage customer service requests'**
  String get serviceRequestsDesc;

  /// No description provided for @branchAssets.
  ///
  /// In en, this message translates to:
  /// **'Branch Assets'**
  String get branchAssets;

  /// No description provided for @branchAssetsDesc.
  ///
  /// In en, this message translates to:
  /// **'Register and manage branch assets'**
  String get branchAssetsDesc;

  /// No description provided for @details.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get details;

  /// No description provided for @newRequest.
  ///
  /// In en, this message translates to:
  /// **'New Request'**
  String get newRequest;

  /// No description provided for @searchRequestHint.
  ///
  /// In en, this message translates to:
  /// **'Search request no, customer...'**
  String get searchRequestHint;

  /// No description provided for @statusAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get statusAll;

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusPending;

  /// No description provided for @statusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get statusInProgress;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @emptyServiceRequests.
  ///
  /// In en, this message translates to:
  /// **'No service requests found.'**
  String get emptyServiceRequests;

  /// No description provided for @createNewRequestBtn.
  ///
  /// In en, this message translates to:
  /// **'Create New Request'**
  String get createNewRequestBtn;

  /// No description provided for @syncingServiceRequests.
  ///
  /// In en, this message translates to:
  /// **'Syncing Service Requests...'**
  String get syncingServiceRequests;

  /// No description provided for @syncCompleted.
  ///
  /// In en, this message translates to:
  /// **'Sync completed!'**
  String get syncCompleted;

  /// No description provided for @syncFailed.
  ///
  /// In en, this message translates to:
  /// **'Sync failed: {error}'**
  String syncFailed(String error);

  /// No description provided for @allStatus.
  ///
  /// In en, this message translates to:
  /// **'All Status'**
  String get allStatus;

  /// No description provided for @allPriority.
  ///
  /// In en, this message translates to:
  /// **'All Priority'**
  String get allPriority;

  /// No description provided for @allDates.
  ///
  /// In en, this message translates to:
  /// **'All Dates'**
  String get allDates;

  /// No description provided for @today.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get today;

  /// No description provided for @yesterday.
  ///
  /// In en, this message translates to:
  /// **'Yesterday'**
  String get yesterday;

  /// No description provided for @serviceProblem.
  ///
  /// In en, this message translates to:
  /// **'Service/Problem'**
  String get serviceProblem;

  /// No description provided for @client.
  ///
  /// In en, this message translates to:
  /// **'Client'**
  String get client;

  /// No description provided for @status.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get status;

  /// No description provided for @priority.
  ///
  /// In en, this message translates to:
  /// **'Priority'**
  String get priority;

  /// No description provided for @priorityLow.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get priorityLow;

  /// No description provided for @priorityMedium.
  ///
  /// In en, this message translates to:
  /// **'Medium'**
  String get priorityMedium;

  /// No description provided for @priorityHigh.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get priorityHigh;

  /// No description provided for @requestedDate.
  ///
  /// In en, this message translates to:
  /// **'Requested Date'**
  String get requestedDate;

  /// No description provided for @totalSalesAmount.
  ///
  /// In en, this message translates to:
  /// **'Total Sales Amount'**
  String get totalSalesAmount;

  /// No description provided for @paidAmount.
  ///
  /// In en, this message translates to:
  /// **'Paid Amount'**
  String get paidAmount;

  /// No description provided for @dueAmount.
  ///
  /// In en, this message translates to:
  /// **'Due Amount'**
  String get dueAmount;

  /// No description provided for @assignTechniciansAndTools.
  ///
  /// In en, this message translates to:
  /// **'Assign Technicians & Tools'**
  String get assignTechniciansAndTools;

  /// No description provided for @completeRequest.
  ///
  /// In en, this message translates to:
  /// **'Complete Request'**
  String get completeRequest;

  /// No description provided for @editServicePriceTitle.
  ///
  /// In en, this message translates to:
  /// **'Edit Service Price'**
  String get editServicePriceTitle;

  /// No description provided for @baseCost.
  ///
  /// In en, this message translates to:
  /// **'Base Cost'**
  String get baseCost;

  /// No description provided for @complexityMultiplier.
  ///
  /// In en, this message translates to:
  /// **'Complexity (Multiplier) *'**
  String get complexityMultiplier;

  /// No description provided for @newPriceLabel.
  ///
  /// In en, this message translates to:
  /// **'New Price (TZS) *'**
  String get newPriceLabel;

  /// No description provided for @newPriceHint.
  ///
  /// In en, this message translates to:
  /// **'Enter service price'**
  String get newPriceHint;

  /// No description provided for @priceUpdatedSuccess.
  ///
  /// In en, this message translates to:
  /// **'Price updated successfully!'**
  String get priceUpdatedSuccess;

  /// No description provided for @validPriceError.
  ///
  /// In en, this message translates to:
  /// **'Please enter a valid price and complexity of at least 0.1!'**
  String get validPriceError;

  /// No description provided for @assignTechniciansToolsTitle.
  ///
  /// In en, this message translates to:
  /// **'Assign Technicians & Tools'**
  String get assignTechniciansToolsTitle;

  /// No description provided for @targetCompletionDate.
  ///
  /// In en, this message translates to:
  /// **'Target Completion Date'**
  String get targetCompletionDate;

  /// No description provided for @selectTechnicians.
  ///
  /// In en, this message translates to:
  /// **'Select Technicians *'**
  String get selectTechnicians;

  /// No description provided for @chosen.
  ///
  /// In en, this message translates to:
  /// **'chosen'**
  String get chosen;

  /// No description provided for @noTechniciansFound.
  ///
  /// In en, this message translates to:
  /// **'No technicians found in this branch.'**
  String get noTechniciansFound;

  /// No description provided for @selectToolsOptional.
  ///
  /// In en, this message translates to:
  /// **'Select Tools (Optional)'**
  String get selectToolsOptional;

  /// No description provided for @noToolsFound.
  ///
  /// In en, this message translates to:
  /// **'No tools registered in this branch.'**
  String get noToolsFound;

  /// No description provided for @quantityToUse.
  ///
  /// In en, this message translates to:
  /// **'Quantity to use'**
  String get quantityToUse;

  /// No description provided for @notEnoughStock.
  ///
  /// In en, this message translates to:
  /// **'Not enough stock available. Max: {max} {unit}'**
  String notEnoughStock(String max, String unit);

  /// No description provided for @stockAvailable.
  ///
  /// In en, this message translates to:
  /// **'Stock available: {stock} {unit}'**
  String stockAvailable(String stock, String unit);

  /// No description provided for @saveAssignment.
  ///
  /// In en, this message translates to:
  /// **'Save Assignment'**
  String get saveAssignment;

  /// No description provided for @selectTechnicianError.
  ///
  /// In en, this message translates to:
  /// **'Please select at least one technician'**
  String get selectTechnicianError;

  /// No description provided for @assignmentSavedSuccess.
  ///
  /// In en, this message translates to:
  /// **'Assignment saved successfully!'**
  String get assignmentSavedSuccess;

  /// No description provided for @pleaseSyncRequestFirst.
  ///
  /// In en, this message translates to:
  /// **'Please sync this request first to assign technicians.'**
  String get pleaseSyncRequestFirst;

  /// No description provided for @tryAgain.
  ///
  /// In en, this message translates to:
  /// **'Try Again'**
  String get tryAgain;

  /// No description provided for @purchasesPageTitle.
  ///
  /// In en, this message translates to:
  /// **'Purchases'**
  String get purchasesPageTitle;

  /// No description provided for @addPurchaseBtn.
  ///
  /// In en, this message translates to:
  /// **'Add Purchase'**
  String get addPurchaseBtn;

  /// No description provided for @addOrOrderBtn.
  ///
  /// In en, this message translates to:
  /// **'Add / Order'**
  String get addOrOrderBtn;

  /// No description provided for @selectActionTitle.
  ///
  /// In en, this message translates to:
  /// **'Select Action'**
  String get selectActionTitle;

  /// No description provided for @addPurchaseSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Receive incoming stock'**
  String get addPurchaseSubtitle;

  /// No description provided for @newPurchaseOrderTitle.
  ///
  /// In en, this message translates to:
  /// **'New Purchase Order'**
  String get newPurchaseOrderTitle;

  /// No description provided for @newPurchaseOrderSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Create order proposal for supplier'**
  String get newPurchaseOrderSubtitle;

  /// No description provided for @purchasedItemsLabel.
  ///
  /// In en, this message translates to:
  /// **'Purchased Items'**
  String get purchasedItemsLabel;

  /// No description provided for @noPurchasesFound.
  ///
  /// In en, this message translates to:
  /// **'No purchases found'**
  String get noPurchasesFound;

  /// No description provided for @searchInvoiceOrSupplier.
  ///
  /// In en, this message translates to:
  /// **'Search Invoice or Supplier...'**
  String get searchInvoiceOrSupplier;

  /// No description provided for @filterAllTime.
  ///
  /// In en, this message translates to:
  /// **'All Time'**
  String get filterAllTime;

  /// No description provided for @filterCustom.
  ///
  /// In en, this message translates to:
  /// **'Custom'**
  String get filterCustom;

  /// No description provided for @supplierLabel.
  ///
  /// In en, this message translates to:
  /// **'Supplier'**
  String get supplierLabel;

  /// No description provided for @grandTotalLabel.
  ///
  /// In en, this message translates to:
  /// **'Grand Total'**
  String get grandTotalLabel;

  /// No description provided for @viewBtn.
  ///
  /// In en, this message translates to:
  /// **'View'**
  String get viewBtn;

  /// No description provided for @purchaseDetailsTitle.
  ///
  /// In en, this message translates to:
  /// **'Purchase Details'**
  String get purchaseDetailsTitle;

  /// No description provided for @purchaseNoLabel.
  ///
  /// In en, this message translates to:
  /// **'Purchase No.'**
  String get purchaseNoLabel;

  /// No description provided for @dateLabel.
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get dateLabel;

  /// No description provided for @itemsLabel.
  ///
  /// In en, this message translates to:
  /// **'Items'**
  String get itemsLabel;

  /// No description provided for @itemLabel.
  ///
  /// In en, this message translates to:
  /// **'Item'**
  String get itemLabel;

  /// No description provided for @qtyLabel.
  ///
  /// In en, this message translates to:
  /// **'Qty'**
  String get qtyLabel;

  /// No description provided for @priceLabel.
  ///
  /// In en, this message translates to:
  /// **'Price'**
  String get priceLabel;

  /// No description provided for @totalLabel.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get totalLabel;

  /// No description provided for @statusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get statusPaid;

  /// No description provided for @statusPartial.
  ///
  /// In en, this message translates to:
  /// **'Partial'**
  String get statusPartial;

  /// No description provided for @statusDue.
  ///
  /// In en, this message translates to:
  /// **'Due'**
  String get statusDue;

  /// No description provided for @transactionsPageTitle.
  ///
  /// In en, this message translates to:
  /// **'Transactions'**
  String get transactionsPageTitle;

  /// No description provided for @searchTransactionsHint.
  ///
  /// In en, this message translates to:
  /// **'Search transactions...'**
  String get searchTransactionsHint;

  /// No description provided for @noTransactionsFound.
  ///
  /// In en, this message translates to:
  /// **'No transactions found.'**
  String get noTransactionsFound;

  /// No description provided for @tapToAddFirstSale.
  ///
  /// In en, this message translates to:
  /// **'Tap the \'+\' button below to record your first sale!'**
  String get tapToAddFirstSale;

  /// No description provided for @filterByType.
  ///
  /// In en, this message translates to:
  /// **'Filter by Type'**
  String get filterByType;

  /// No description provided for @allTransactions.
  ///
  /// In en, this message translates to:
  /// **'All Transactions'**
  String get allTransactions;

  /// No description provided for @saleType.
  ///
  /// In en, this message translates to:
  /// **'Sale'**
  String get saleType;

  /// No description provided for @salesReturnType.
  ///
  /// In en, this message translates to:
  /// **'Sales Return'**
  String get salesReturnType;

  /// No description provided for @quotationType.
  ///
  /// In en, this message translates to:
  /// **'Quotation'**
  String get quotationType;

  /// No description provided for @paymentInType.
  ///
  /// In en, this message translates to:
  /// **'Payment In'**
  String get paymentInType;

  /// No description provided for @paymentOutType.
  ///
  /// In en, this message translates to:
  /// **'Payment Out'**
  String get paymentOutType;

  /// No description provided for @purchaseType.
  ///
  /// In en, this message translates to:
  /// **'Purchase'**
  String get purchaseType;

  /// No description provided for @purchaseReturnType.
  ///
  /// In en, this message translates to:
  /// **'Purchase Return'**
  String get purchaseReturnType;

  /// No description provided for @otherIncomeType.
  ///
  /// In en, this message translates to:
  /// **'Other Income'**
  String get otherIncomeType;

  /// No description provided for @expenseType.
  ///
  /// In en, this message translates to:
  /// **'Expense'**
  String get expenseType;

  /// No description provided for @selectDateRange.
  ///
  /// In en, this message translates to:
  /// **'Select Date Range'**
  String get selectDateRange;

  /// No description provided for @last7Days.
  ///
  /// In en, this message translates to:
  /// **'Last 7 Days'**
  String get last7Days;

  /// No description provided for @customRange.
  ///
  /// In en, this message translates to:
  /// **'Custom Range'**
  String get customRange;

  /// No description provided for @changeBtn.
  ///
  /// In en, this message translates to:
  /// **'CHANGE'**
  String get changeBtn;

  /// No description provided for @recordPaymentTitle.
  ///
  /// In en, this message translates to:
  /// **'Record Payment'**
  String get recordPaymentTitle;

  /// No description provided for @payInBtn.
  ///
  /// In en, this message translates to:
  /// **'Pay In'**
  String get payInBtn;

  /// No description provided for @dueText.
  ///
  /// In en, this message translates to:
  /// **'Due'**
  String get dueText;

  /// No description provided for @noPendingSalesFound.
  ///
  /// In en, this message translates to:
  /// **'No pending sales or purchases found.'**
  String get noPendingSalesFound;

  /// No description provided for @addPurchaseTitle.
  ///
  /// In en, this message translates to:
  /// **'Add Purchase'**
  String get addPurchaseTitle;

  /// No description provided for @purchaseInfoLabel.
  ///
  /// In en, this message translates to:
  /// **'Purchase Information'**
  String get purchaseInfoLabel;

  /// No description provided for @supplierHint.
  ///
  /// In en, this message translates to:
  /// **'Supplier'**
  String get supplierHint;

  /// No description provided for @selectedProductsLabel.
  ///
  /// In en, this message translates to:
  /// **'Selected Products'**
  String get selectedProductsLabel;

  /// No description provided for @addProductBtn.
  ///
  /// In en, this message translates to:
  /// **'Add Product'**
  String get addProductBtn;

  /// No description provided for @emptyCartMsg.
  ///
  /// In en, this message translates to:
  /// **'No products in the cart.'**
  String get emptyCartMsg;

  /// No description provided for @savePurchaseBtn.
  ///
  /// In en, this message translates to:
  /// **'SAVE PURCHASE'**
  String get savePurchaseBtn;

  /// No description provided for @selectProductModalTitle.
  ///
  /// In en, this message translates to:
  /// **'Select Product'**
  String get selectProductModalTitle;

  /// No description provided for @stockLabel.
  ///
  /// In en, this message translates to:
  /// **'Stock'**
  String get stockLabel;

  /// No description provided for @quantityLabel.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get quantityLabel;

  /// No description provided for @buyPriceLabel.
  ///
  /// In en, this message translates to:
  /// **'Buy Price'**
  String get buyPriceLabel;

  /// No description provided for @cancelBtn.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancelBtn;

  /// No description provided for @addToCartBtn.
  ///
  /// In en, this message translates to:
  /// **'Add to Cart'**
  String get addToCartBtn;

  /// No description provided for @savingMsg.
  ///
  /// In en, this message translates to:
  /// **'Saving...'**
  String get savingMsg;

  /// No description provided for @pleaseSelectSupplier.
  ///
  /// In en, this message translates to:
  /// **'Please select a supplier.'**
  String get pleaseSelectSupplier;

  /// No description provided for @pleaseSelectDate.
  ///
  /// In en, this message translates to:
  /// **'Please select a date.'**
  String get pleaseSelectDate;

  /// No description provided for @successSaveMsg.
  ///
  /// In en, this message translates to:
  /// **'Saved successfully!'**
  String get successSaveMsg;

  /// No description provided for @cashSale.
  ///
  /// In en, this message translates to:
  /// **'Cash Sale'**
  String get cashSale;

  /// No description provided for @systemCreator.
  ///
  /// In en, this message translates to:
  /// **'System'**
  String get systemCreator;

  /// No description provided for @unknownSupplier.
  ///
  /// In en, this message translates to:
  /// **'Unknown Supplier'**
  String get unknownSupplier;

  /// No description provided for @externalOrders.
  ///
  /// In en, this message translates to:
  /// **'External Orders'**
  String get externalOrders;

  /// No description provided for @externalOrdersDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage online orders placed by customers'**
  String get externalOrdersDesc;

  /// No description provided for @suppliers.
  ///
  /// In en, this message translates to:
  /// **'Suppliers'**
  String get suppliers;

  /// No description provided for @suppliersDesc.
  ///
  /// In en, this message translates to:
  /// **'Register and manage your suppliers'**
  String get suppliersDesc;

  /// No description provided for @invoiceSettings.
  ///
  /// In en, this message translates to:
  /// **'Invoice Settings'**
  String get invoiceSettings;

  /// No description provided for @invoiceSettingsDesc.
  ///
  /// In en, this message translates to:
  /// **'Manage signatures, stamps, and terms'**
  String get invoiceSettingsDesc;

  /// No description provided for @bluetoothPrinters.
  ///
  /// In en, this message translates to:
  /// **'Bluetooth Printers'**
  String get bluetoothPrinters;

  /// No description provided for @bluetoothPrintersDesc.
  ///
  /// In en, this message translates to:
  /// **'Connect to thermal receipt printers'**
  String get bluetoothPrintersDesc;

  /// No description provided for @verifyInvoice.
  ///
  /// In en, this message translates to:
  /// **'Verify Invoice'**
  String get verifyInvoice;

  /// No description provided for @verifyInvoiceDesc.
  ///
  /// In en, this message translates to:
  /// **'Scan QR code or use security ID'**
  String get verifyInvoiceDesc;

  /// No description provided for @searchServices.
  ///
  /// In en, this message translates to:
  /// **'Search Services...'**
  String get searchServices;

  /// No description provided for @registerFirstServiceTitle.
  ///
  /// In en, this message translates to:
  /// **'Register Your First Service'**
  String get registerFirstServiceTitle;

  /// No description provided for @registerFirstServiceDesc.
  ///
  /// In en, this message translates to:
  /// **'Your business has no services registered yet. Click the button below to get started.'**
  String get registerFirstServiceDesc;

  /// No description provided for @startHere.
  ///
  /// In en, this message translates to:
  /// **'Start Here'**
  String get startHere;

  /// No description provided for @noServicesFound.
  ///
  /// In en, this message translates to:
  /// **'No services found'**
  String get noServicesFound;

  /// No description provided for @synced.
  ///
  /// In en, this message translates to:
  /// **'Synced'**
  String get synced;

  /// No description provided for @pending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get pending;

  /// No description provided for @addService.
  ///
  /// In en, this message translates to:
  /// **'Add Service'**
  String get addService;

  /// No description provided for @editService.
  ///
  /// In en, this message translates to:
  /// **'Edit Service'**
  String get editService;

  /// No description provided for @addNewService.
  ///
  /// In en, this message translates to:
  /// **'Add New Service'**
  String get addNewService;

  /// No description provided for @serviceName.
  ///
  /// In en, this message translates to:
  /// **'Service Name'**
  String get serviceName;

  /// No description provided for @descriptionOptional.
  ///
  /// In en, this message translates to:
  /// **'Description (Optional)'**
  String get descriptionOptional;

  /// No description provided for @costPrice.
  ///
  /// In en, this message translates to:
  /// **'Cost (Price)'**
  String get costPrice;

  /// No description provided for @durationMins.
  ///
  /// In en, this message translates to:
  /// **'Duration (Mins)'**
  String get durationMins;

  /// No description provided for @category.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get category;

  /// No description provided for @addCategory.
  ///
  /// In en, this message translates to:
  /// **'Add Category'**
  String get addCategory;

  /// No description provided for @selectCategory.
  ///
  /// In en, this message translates to:
  /// **'Select Category'**
  String get selectCategory;

  /// No description provided for @addServiceCategory.
  ///
  /// In en, this message translates to:
  /// **'Add Service Category'**
  String get addServiceCategory;

  /// No description provided for @categoryName.
  ///
  /// In en, this message translates to:
  /// **'Category Name'**
  String get categoryName;

  /// No description provided for @confirmDeleteServiceMsg.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to delete this service?'**
  String get confirmDeleteServiceMsg;

  /// No description provided for @deleteService.
  ///
  /// In en, this message translates to:
  /// **'Delete Service'**
  String get deleteService;

  /// No description provided for @general.
  ///
  /// In en, this message translates to:
  /// **'General'**
  String get general;

  /// No description provided for @add.
  ///
  /// In en, this message translates to:
  /// **'Add'**
  String get add;

  /// No description provided for @addSale.
  ///
  /// In en, this message translates to:
  /// **'Add Sale'**
  String get addSale;

  /// No description provided for @subtotal.
  ///
  /// In en, this message translates to:
  /// **'Subtotal'**
  String get subtotal;

  /// No description provided for @addDiscount.
  ///
  /// In en, this message translates to:
  /// **'Add Discount'**
  String get addDiscount;

  /// No description provided for @addDiscountTsh.
  ///
  /// In en, this message translates to:
  /// **'Add Discount (TSh)'**
  String get addDiscountTsh;

  /// No description provided for @addTax.
  ///
  /// In en, this message translates to:
  /// **'Add TAX'**
  String get addTax;

  /// No description provided for @addTaxPercent.
  ///
  /// In en, this message translates to:
  /// **'Add TAX (%)'**
  String get addTaxPercent;

  /// No description provided for @overallDiscount.
  ///
  /// In en, this message translates to:
  /// **'Overall Discount'**
  String get overallDiscount;

  /// No description provided for @grandTotal.
  ///
  /// In en, this message translates to:
  /// **'Grand Total'**
  String get grandTotal;

  /// No description provided for @addAdditionalChargesTsh.
  ///
  /// In en, this message translates to:
  /// **'Add Additional Charges (TSh)'**
  String get addAdditionalChargesTsh;

  /// No description provided for @apply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get apply;

  /// No description provided for @ok.
  ///
  /// In en, this message translates to:
  /// **'Sawa'**
  String get ok;

  /// No description provided for @pleaseAddAtLeastOneItem.
  ///
  /// In en, this message translates to:
  /// **'Tafadhali ongeza angalau bidhaa moja kwenye kikapu!'**
  String get pleaseAddAtLeastOneItem;

  /// No description provided for @errorPrefix.
  ///
  /// In en, this message translates to:
  /// **'Hitilafu:'**
  String get errorPrefix;

  /// No description provided for @paidStatus.
  ///
  /// In en, this message translates to:
  /// **'Paid (Imelipwa)'**
  String get paidStatus;

  /// No description provided for @unpaidStatus.
  ///
  /// In en, this message translates to:
  /// **'Unpaid (Mkopo)'**
  String get unpaidStatus;

  /// No description provided for @eg1000.
  ///
  /// In en, this message translates to:
  /// **'e.g. 1000'**
  String get eg1000;

  /// No description provided for @eg18.
  ///
  /// In en, this message translates to:
  /// **'e.g. 18'**
  String get eg18;

  /// No description provided for @eg5000.
  ///
  /// In en, this message translates to:
  /// **'e.g. 5000'**
  String get eg5000;

  /// No description provided for @enterPartyName.
  ///
  /// In en, this message translates to:
  /// **'Enter party name...'**
  String get enterPartyName;

  /// No description provided for @searchAndSelectItem.
  ///
  /// In en, this message translates to:
  /// **'Search & Select Item/Service'**
  String get searchAndSelectItem;

  /// No description provided for @priceTsh.
  ///
  /// In en, this message translates to:
  /// **'Price (TSh)'**
  String get priceTsh;

  /// No description provided for @quantity.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get quantity;

  /// No description provided for @aboutThisPage.
  ///
  /// In en, this message translates to:
  /// **'Kuhusu ukurasa huu'**
  String get aboutThisPage;

  /// No description provided for @customerOptional.
  ///
  /// In en, this message translates to:
  /// **'Select Customer (Optional)'**
  String get customerOptional;

  /// No description provided for @confirmSale.
  ///
  /// In en, this message translates to:
  /// **'Confirm Sale'**
  String get confirmSale;

  /// No description provided for @addNewItem.
  ///
  /// In en, this message translates to:
  /// **'Add New Item'**
  String get addNewItem;

  /// No description provided for @allCategories.
  ///
  /// In en, this message translates to:
  /// **'All Categories'**
  String get allCategories;

  /// No description provided for @noProductsOrServicesFound.
  ///
  /// In en, this message translates to:
  /// **'No products or services found.'**
  String get noProductsOrServicesFound;

  /// No description provided for @discountTshPrefix.
  ///
  /// In en, this message translates to:
  /// **'Discount: TSh'**
  String get discountTshPrefix;

  /// No description provided for @fastMovingProductsTitle.
  ///
  /// In en, this message translates to:
  /// **'Fast Moving Products'**
  String get fastMovingProductsTitle;

  /// No description provided for @fastMovingProductsSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Fast-selling products analysis & reorder alerts'**
  String get fastMovingProductsSubtitle;

  /// No description provided for @businessInsightTitle.
  ///
  /// In en, this message translates to:
  /// **'StockFlow Business Insight'**
  String get businessInsightTitle;

  /// No description provided for @fastMovingItems.
  ///
  /// In en, this message translates to:
  /// **'Fast Moving'**
  String get fastMovingItems;

  /// No description provided for @reorderSoon.
  ///
  /// In en, this message translates to:
  /// **'Reorder Soon'**
  String get reorderSoon;

  /// No description provided for @topSeller.
  ///
  /// In en, this message translates to:
  /// **'Top Seller'**
  String get topSeller;

  /// No description provided for @allFilter.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get allFilter;

  /// No description provided for @fastFilter.
  ///
  /// In en, this message translates to:
  /// **'Fast Selling'**
  String get fastFilter;

  /// No description provided for @reorderFilter.
  ///
  /// In en, this message translates to:
  /// **'Reorder Alert'**
  String get reorderFilter;

  /// No description provided for @slowFilter.
  ///
  /// In en, this message translates to:
  /// **'Slow Moving'**
  String get slowFilter;

  /// No description provided for @noSalesFilter.
  ///
  /// In en, this message translates to:
  /// **'No Sales'**
  String get noSalesFilter;

  /// No description provided for @searchProductHint.
  ///
  /// In en, this message translates to:
  /// **'Search product by name or SKU...'**
  String get searchProductHint;

  /// No description provided for @sortByLabel.
  ///
  /// In en, this message translates to:
  /// **'Sort By:'**
  String get sortByLabel;

  /// No description provided for @sortFastest.
  ///
  /// In en, this message translates to:
  /// **'Fastest Selling'**
  String get sortFastest;

  /// No description provided for @sortMostSold.
  ///
  /// In en, this message translates to:
  /// **'Most Sold Quantity'**
  String get sortMostSold;

  /// No description provided for @sortHighestSales.
  ///
  /// In en, this message translates to:
  /// **'Highest Sales (TZS)'**
  String get sortHighestSales;

  /// No description provided for @sortLowestStock.
  ///
  /// In en, this message translates to:
  /// **'Lowest Stock'**
  String get sortLowestStock;

  /// No description provided for @reorderSectionTitle.
  ///
  /// In en, this message translates to:
  /// **'Products Needing Immediate Restock'**
  String get reorderSectionTitle;

  /// No description provided for @reorderSectionSubtitle.
  ///
  /// In en, this message translates to:
  /// **'These products are out of stock or running low. Order soon.'**
  String get reorderSectionSubtitle;

  /// No description provided for @stockOK.
  ///
  /// In en, this message translates to:
  /// **'Stock OK'**
  String get stockOK;

  /// No description provided for @speedVelocity.
  ///
  /// In en, this message translates to:
  /// **'Speed'**
  String get speedVelocity;

  /// No description provided for @closeButton.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get closeButton;

  /// No description provided for @mostProfitableLabel.
  ///
  /// In en, this message translates to:
  /// **'Most Profitable'**
  String get mostProfitableLabel;

  /// No description provided for @itemsUnit.
  ///
  /// In en, this message translates to:
  /// **'Items'**
  String get itemsUnit;

  /// No description provided for @earnedProfit.
  ///
  /// In en, this message translates to:
  /// **'Profit Earned'**
  String get earnedProfit;

  /// No description provided for @currentStockLabel.
  ///
  /// In en, this message translates to:
  /// **'Stock Left'**
  String get currentStockLabel;

  /// No description provided for @estimatedStockoutDate.
  ///
  /// In en, this message translates to:
  /// **'Estimated Stockout Date'**
  String get estimatedStockoutDate;

  /// No description provided for @sortHighestProfit.
  ///
  /// In en, this message translates to:
  /// **'Highest Profit (TZS)'**
  String get sortHighestProfit;

  /// No description provided for @reportsAnalyticsTitle.
  ///
  /// In en, this message translates to:
  /// **'Reports & Analytics'**
  String get reportsAnalyticsTitle;

  /// No description provided for @reportsAnalyticsSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Business Reports & Financial Analytics'**
  String get reportsAnalyticsSubtitle;

  /// No description provided for @paymentSettingsTitle.
  ///
  /// In en, this message translates to:
  /// **'Payment Settings'**
  String get paymentSettingsTitle;

  /// No description provided for @paymentSettingsAccounts.
  ///
  /// In en, this message translates to:
  /// **'Payment Accounts & Lipa Namba'**
  String get paymentSettingsAccounts;

  /// No description provided for @paymentSettingsDescription.
  ///
  /// In en, this message translates to:
  /// **'Set mobile money, bank accounts and payment instructions'**
  String get paymentSettingsDescription;

  /// No description provided for @paymentSettingsIntro.
  ///
  /// In en, this message translates to:
  /// **'Add mobile money and bank details for customer payments.'**
  String get paymentSettingsIntro;

  /// No description provided for @paymentSettingsMobileMoney.
  ///
  /// In en, this message translates to:
  /// **'Lipa Namba / Mobile Money'**
  String get paymentSettingsMobileMoney;

  /// No description provided for @paymentSettingsTillNumber.
  ///
  /// In en, this message translates to:
  /// **'Till Number / Lipa Namba'**
  String get paymentSettingsTillNumber;

  /// No description provided for @paymentSettingsTillName.
  ///
  /// In en, this message translates to:
  /// **'Till Account Name'**
  String get paymentSettingsTillName;

  /// No description provided for @paymentSettingsOperators.
  ///
  /// In en, this message translates to:
  /// **'Accepted Operators'**
  String get paymentSettingsOperators;

  /// No description provided for @paymentSettingsBank.
  ///
  /// In en, this message translates to:
  /// **'Bank Account (Optional)'**
  String get paymentSettingsBank;

  /// No description provided for @paymentSettingsBankName.
  ///
  /// In en, this message translates to:
  /// **'Bank Name'**
  String get paymentSettingsBankName;

  /// No description provided for @paymentSettingsAccountNumber.
  ///
  /// In en, this message translates to:
  /// **'Bank Account Number'**
  String get paymentSettingsAccountNumber;

  /// No description provided for @paymentSettingsAccountName.
  ///
  /// In en, this message translates to:
  /// **'Bank Account Name'**
  String get paymentSettingsAccountName;

  /// No description provided for @paymentSettingsInstructions.
  ///
  /// In en, this message translates to:
  /// **'Payment Instructions'**
  String get paymentSettingsInstructions;

  /// No description provided for @paymentSettingsInstructionsLabel.
  ///
  /// In en, this message translates to:
  /// **'Instructions for customers'**
  String get paymentSettingsInstructionsLabel;

  /// No description provided for @paymentSettingsSaved.
  ///
  /// In en, this message translates to:
  /// **'Payment settings saved.'**
  String get paymentSettingsSaved;

  /// No description provided for @paymentSettingsLoadFailed.
  ///
  /// In en, this message translates to:
  /// **'Could not load payment settings.'**
  String get paymentSettingsLoadFailed;

  /// No description provided for @paymentSettingsSaveFailed.
  ///
  /// In en, this message translates to:
  /// **'Could not save payment settings.'**
  String get paymentSettingsSaveFailed;

  /// No description provided for @paymentSettingsConnectionFailed.
  ///
  /// In en, this message translates to:
  /// **'Could not connect. Check your connection and try again.'**
  String get paymentSettingsConnectionFailed;

  /// No description provided for @paymentSettingsSignInAgain.
  ///
  /// In en, this message translates to:
  /// **'Please sign in again.'**
  String get paymentSettingsSignInAgain;

  /// No description provided for @paymentSettingsRetry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get paymentSettingsRetry;

  /// No description provided for @branchUseCurrentLocation.
  ///
  /// In en, this message translates to:
  /// **'Use current location (GPS)'**
  String get branchUseCurrentLocation;

  /// No description provided for @branchGettingLocation.
  ///
  /// In en, this message translates to:
  /// **'Getting GPS location...'**
  String get branchGettingLocation;

  /// No description provided for @branchLocationCaptured.
  ///
  /// In en, this message translates to:
  /// **'Current location captured. Save changes to update the branch.'**
  String get branchLocationCaptured;

  /// No description provided for @branchGpsDisabled.
  ///
  /// In en, this message translates to:
  /// **'Location services are off. Enable GPS and try again.'**
  String get branchGpsDisabled;

  /// No description provided for @branchGpsDenied.
  ///
  /// In en, this message translates to:
  /// **'Allow location access to capture your current location.'**
  String get branchGpsDenied;

  /// No description provided for @branchGpsDeniedForever.
  ///
  /// In en, this message translates to:
  /// **'Location access is blocked. Enable it in app settings.'**
  String get branchGpsDeniedForever;

  /// No description provided for @branchGpsTimeout.
  ///
  /// In en, this message translates to:
  /// **'GPS took too long. Move to an open area and try again.'**
  String get branchGpsTimeout;

  /// No description provided for @branchGpsUnsupported.
  ///
  /// In en, this message translates to:
  /// **'GPS capture is not supported on this device. Pick the location on the map.'**
  String get branchGpsUnsupported;

  /// No description provided for @branchGpsUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Could not get your location. Please try again.'**
  String get branchGpsUnavailable;

  /// No description provided for @branchLocationSettings.
  ///
  /// In en, this message translates to:
  /// **'Location settings'**
  String get branchLocationSettings;

  /// No description provided for @branchAppSettings.
  ///
  /// In en, this message translates to:
  /// **'App settings'**
  String get branchAppSettings;

  /// No description provided for @branchLocationDetails.
  ///
  /// In en, this message translates to:
  /// **'Location Details'**
  String get branchLocationDetails;

  /// No description provided for @branchLatitude.
  ///
  /// In en, this message translates to:
  /// **'Latitude'**
  String get branchLatitude;

  /// No description provided for @branchLongitude.
  ///
  /// In en, this message translates to:
  /// **'Longitude'**
  String get branchLongitude;

  /// No description provided for @branchPickOnMap.
  ///
  /// In en, this message translates to:
  /// **'Pick on Map'**
  String get branchPickOnMap;

  /// No description provided for @saleUnitLabel.
  ///
  /// In en, this message translates to:
  /// **'Selling unit'**
  String get saleUnitLabel;

  /// No description provided for @saleUnitSellingPrice.
  ///
  /// In en, this message translates to:
  /// **'Selling price'**
  String get saleUnitSellingPrice;

  /// No description provided for @saleUnitAvailableStock.
  ///
  /// In en, this message translates to:
  /// **'Available stock'**
  String get saleUnitAvailableStock;

  /// No description provided for @saleUnitStockDeduction.
  ///
  /// In en, this message translates to:
  /// **'Stock to deduct'**
  String get saleUnitStockDeduction;

  /// No description provided for @saleUnitInvalidQuantity.
  ///
  /// In en, this message translates to:
  /// **'Enter a positive quantity that follows the decimal setting (up to 3 decimal places).'**
  String get saleUnitInvalidQuantity;

  /// No description provided for @saleUnitInvalidPrice.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid selling price for this unit (up to 2 decimal places).'**
  String get saleUnitInvalidPrice;

  /// No description provided for @saleUnitInsufficientStock.
  ///
  /// In en, this message translates to:
  /// **'Insufficient stock for this quantity and unit.'**
  String get saleUnitInsufficientStock;
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['en', 'sw'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {


  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'en': return AppLocalizationsEn();
    case 'sw': return AppLocalizationsSw();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.'
  );
}
