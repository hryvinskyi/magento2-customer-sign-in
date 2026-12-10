# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-10

### Added
- Pools for a store's own rules, filled from a global `etc/di.xml`: factor-change listeners
  (`Model\Notification\FactorChangeListeners`, `listeners`), factor details (`Model\FactorDetails`, `providers`),
  enrolment admissions (`Model\EnrolmentAdmissions`), verification admissions and claims
  (`Model\VerificationAdmissions`, `Model\VerificationClaims`) sign-in listeners
  (`Model\SignInPassedListeners`) and second-step failure listeners (`Model\SecondStepFailedListeners`).
- The verification gate asks the admissions before the hourly budget and the claims after the entry is reserved, and
  tells the listeners about every check that passed or failed. A first step by a method that also verifies (a
  passkey) tells the sign-in listeners too; a first step by a method that only signs in (a password, an e-mailed
  code) does not, since it proved no second step.
- `FactorEnrolmentInterface::enrol()` asks the enrolment admissions before it writes anything.
- A removed factor's details are read before its method's data is deleted, and given to the listeners.
- **Who Needs a Second Step** (`customer_sign_in/general/require_second_step_coverage`): `all` covers every customer
  group, groups created later included; `groups`, the default, keeps the chosen groups.

- `Api\SettingNumberInterface` (`@api`): the suite's one rule for number settings. A stored value is a number only
  when it is an integer or a text of digits alone and is not below the setting's least value; anything else, a missing
  value included, is none, and the reader takes its shipped default.
- `Model\Config\Backend\SettingNumberValue`: the backend model that refuses, on save in the admin and through
  `bin/magento config:set`, a number setting the rule does not take at the field's least value, with
  `"<value>" is not a whole number of <least> or more written with digits alone.` and, when the field configures one, a
  sentence on what the least value does (`leastMeaning`). Its virtual types `Model\Config\Backend\NumberOfOneOrMore`
  and `Model\Config\Backend\NumberOfZeroOrMore` are the backend models of the suite's number fields, and of a store's
  own. A value written into `app/etc/env.php` or `app/etc/config.php` by hand, or stored by code, is not checked.
- `SignInFlowInterface::pendingEndedBy()`: an expired pending sign-in answers `Expired`, one whose entries were used
  up answers `AttemptsExhausted`, also after the wrong entry that used the last one closed it. The session keeps the
  closed sign-in until the customer starts another one, cancels it, or signs in; then it answers null.
- Composer suggests `hryvinskyi/magento2-customer-sign-in-protection` and
  `hryvinskyi/magento2-customer-sign-in-set-up-confirmation`.

### Changed
- The four numbers of **General** (**Second Step Time Limit**, **Second Step Attempts**, **Wrong Second Step Entries
  per Hour**, **Recent Sign-in Window**) are read by `Api\SettingNumberInterface`: a value with spaces around it or a
  sign (` 15 `, `+15`), which was read as its number, is now read as the default. The four are refused on save when
  they are no whole number of 1 or more written with digits alone.
- **Second Step Time Limit** (`customer_sign_in/general/pending_lifetime`) is at most 1440 minutes (a day): a larger
  value is read as 1440, and the admin field refuses it. The daily purge deletes pending sign-ins started more than a
  day ago, so a longer limit would end a pending sign-in that is still live.
- The verification gate's hourly failure budget and its factor checks, and the enrolment's checks of the admissions,
  the method and the name, are classes of their own (`Model\FailureBudget`, `Model\SecondStepFactors`,
  `Model\EnrolmentValidator`); behaviour is unchanged.
- Factor-change listeners run once the enrolment's transaction is written. Inside a transaction the caller holds open,
  that is before the caller commits.
- A storefront registration counts as a password check: the session it opens is a recent sign-in, so a new customer
  adds their first sign-in method without signing in again.
- The customer e-mail about factor changes is the first listener of the factor-change pool.
- A second-step entry sent after the pending sign-in's entries were used up is refused with `AttemptsExhausted`
  (`There were too many wrong entries. Sign in again.` on the storefront) instead of `NoPending`.
- Opening the customer session closes and forgets the session's pending sign-in, whatever its state; one past its
  time limit was left open before.

### Removed
- The internal `Model\Notification\FactorChangeNotifierInterface`; a store's own reaction to a change is a
  factor-change listener.

## [1.0.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-customer-sign-in-admin-ui`, `hryvinskyi/magento2-customer-sign-in-email`,
  `hryvinskyi/magento2-customer-sign-in-frontend`, `hryvinskyi/magento2-customer-sign-in-gdpr`,
  `hryvinskyi/magento2-customer-sign-in-passkey`, `hryvinskyi/magento2-customer-sign-in-persistent`,
  `hryvinskyi/magento2-customer-sign-in-sms` and `hryvinskyi/magento2-customer-sign-in-totp`.

## [1.0.0] - 2026-12-02

### Added
- The sign-in method pool (`methods` argument of `Model\MethodPool`, filled from each contributing module's global
  `etc/di.xml`); a contribution whose key differs from its method's code is refused when the pool is built. The
  engine contributes the recovery codes itself (method `recovery`).
- A customer's factors (`CustomerFactorsInterface`), and their enrolment and removal (`FactorEnrolmentInterface`):
  one transaction per enrolment, including the method's own data; the first factor whose method makes a second step
  due creates ten recovery codes, and removing the last one deletes them.
- Recovery codes (`RecoveryCodesInterface`): ten codes of ten characters, shown as `XXXXX-XXXXX`, kept only as keyed
  hashes bound to the customer, read case-insensitively and without separators, each used once.
- The pending sign-in between a first and a second step, kept in table `hryvinskyi_customer_sign_in_pending` with
  only a random token in the customer session; each second-step entry is reserved by one conditional update.
- The sign-in flow (`SignInFlowInterface`) and the verification gate (`VerificationGateInterface`), with a sliding
  hourly budget of failed second-step entries per customer. While customer accounts are shared per website
  (`customer/account_share/scope` = 1), a first step for an account of another website is refused with
  `RefusalReason::WrongWebsite` and opens nothing.
- E-mails to the customer when a sign-in method is added or removed and when a recovery code is used.
- No e-mail for a removal made by a data-erasure run (`RemovalActor::Erasure`); the run answers to the person for it.
- Configuration section `customer_sign_in` (Customers tab) with group `general`; ACL resources
  `Hryvinskyi_CustomerSignIn::config` and `Hryvinskyi_CustomerSignIn::manage_factors`.
- Tables `hryvinskyi_customer_sign_in_factor`, `hryvinskyi_customer_sign_in_recovery_code` and
  `hryvinskyi_customer_sign_in_pending`, all deleted with the customer.
- Cron job `hryvinskyi_customer_sign_in_pending_purge` (daily, 03:23): deletes pending sign-ins started more than
  24 hours ago.
- The password guard: after a customer's password is verified (`AccountManagementInterface::authenticate()`),
  signing that customer into the storefront session in the same request parks the sign-in as a pending sign-in when
  their sign-ins need a second step, and a customer access token for them is refused with
  `VerificationRequiredException` (REST answers 401, the GraphQL `generateCustomerToken` mutation an authentication
  error). Sessions opened without a password check — store switching, an administrator signed in as the customer,
  registration — are not touched. `ParkedSignInInterface` tells whether the current request parked a sign-in. A
  parked sign-in leaves no trace of the customer in the guest session: the tax class and default tax addresses the
  password check's login event wrote are removed, and the visitor it bound to the customer is unbound.
- The recent sign-in (`RecentSignInInterface`): a password sign-in or a sign-in of this suite stamps the session
  with the customer and the time; the stamp is cleared on sign-out and counts as recent for
  `customer_sign_in/general/recent_sign_in_window` minutes, for that customer only.
- A website can require a second sign-in step from the customers of chosen groups: **Require a Second Step**
  (`customer_sign_in/general/require_second_step`, default **No**) and **Customer Groups That Need a Second Step**
  (`customer_sign_in/general/require_second_step_groups`), both set for the default scope or a website.
  `Model\SecondStepRequirement` implements `SecondStepRequirementInterface`; it covers nobody while no group is chosen
  or no method that makes a second step due is switched on for the website, and reads the customer's group from the
  account on every check.
- A customer access token by password (REST `POST /V1/integration/customer/token`, the GraphQL
  `generateCustomerToken` mutation, SOAP) is refused with `SecondStepSetUpRequiredException` when the requirement of
  the website the customer's account belongs to covers them and they have no second step. A token issued without a
  password check in the request is left alone.
- A customer whom the requirement of the request's website covers cannot remove their last factor that makes a
  second step due: "Your store requires a second sign-in step. Add another method before you remove this one." A
  store administrator and a data-erasure run can remove it.
