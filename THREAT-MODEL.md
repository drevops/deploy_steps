# Threat model: Deploy Steps
<!-- threat-model-format: 1 -->

## System

Deploy Steps (`drupal/deploy_steps`) is a Drupal module for Drupal `^11.4 || ^12` on PHP 8.3 and later. It runs the deploy step plugins of every enabled module on every `deploy:hook`, with Drush `^12.5 || ^13 || ^14 || ^15`.

It has no routes, forms, permissions or settings page. Its only entry points are the Drush command hooks in `src/Drush/Commands/DeployStepCommands.php`, the Console event listener in `src/Drush/Listeners/DeployStepListener.php` and the Console event subscriber in `src/EventSubscriber/DeployStepSubscriber.php`, so it runs only inside a CLI process of `drush` or of `dr`, the command line of Drupal core.

Sites run it during their deploys on their own hosts, production included, with the site's database credentials and file system access (assumed).

The extension that ships is `src/`, `deploy_steps.info.yml`, `deploy_steps.services.yml` and the opt-in `modules/deploy_steps_example/` submodule. `tests/`, `scripts/`, `.github/`, `Makefile` and `.ahoy.yml` are development tooling, and `.gitattributes` marks them `export-ignore`.

GitHub hosts the source. `.github/workflows/deploy.yml` pushes tested branches and version tags to `DEPLOY_REMOTE`, which is the Drupal.org project repository that sites install from (assumed). The repository doesn't say whether the project has Drupal.org security advisory coverage, and `SECURITY.md` names a reporting channel for each case.

## Principals

- P1 Fork contributor: anyone with a GitHub account who opens a pull request from a fork against a `[0-9]+.x` branch. Controls: every file in the pull request head, including `scripts/eddy-tooling`, `composer.json`, the tests and the workflow files, plus the branch name and the pull request metadata. Trusted for: nothing.
- P2 Upstream supplier: the authors of the GitHub Actions, the `drevops/eddy-tooling` package, the Semgrep image, Drupal core, Drush and Symfony. Controls: the code that the CI jobs and the module run. Trusted for: the release that a commit SHA pin, an image digest or a version constraint selects, such as `~1.6.2` in `scripts/.eddy-tooling-version`.
- P3 Collaborator with write access: pushes branches to the base repository and opens same-repository pull requests. Controls: branch names and branch content. Through merges, it also controls the content of the default branch and the major branches. Trusted for: changes that pass the required checks of the default branch ruleset and a maintainer's review (assumed).
- P4 Deploy pipeline operator: the CI system or person that runs `deploy` or `deploy:hook` on a site, with `drush` or `dr`. Controls: the process environment that `EnvTrait::env()` reads, including the `DRUPAL_MIGRATION_*` variables. It also controls the site alias and the global options that `DrushTrait::drush()` passes on through `Drush::redispatchOptions()`, and under `dr` the `--url` option. Trusted for: running the deploy with the site's full privileges (assumed).
- P5 Site developer: writes `settings.php` and the code of the modules that a site enables. Controls: `$settings['environment']`, `$settings['deploy_steps_example_command']`, every `DeployStep` plugin class and every `hook_deploy_step_info_alter()` implementation. Trusted for: arbitrary code execution at deploy time.
- P6 Maintainer: holds the maintain or admin role on the repository. Controls: version tags, which the `tags` ruleset lets only these roles create, move or delete; approvals in the `release` environment; the deploy secrets and the `DEPLOY_*` repository variables. Trusted for: everything that ships.

## Assets

- A1 The deploy process: it runs on the site host with the site's database credentials and file system (assumed), so code execution in a step controls the site.
- A2 Deploy ordering: post-phase steps assume that the deploy hooks completed, so a step that runs after a failed `deploy:hook` works against a half-updated site.
- A3 Deploy secrets: `DEPLOY_SSH_KEY`, `DEPLOY_REMOTE`, `DEPLOY_USER_NAME` and `DEPLOY_USER_EMAIL` in the `release` and `canary` environments, which push to the destination repository.
- A4 Released code: the Drupal.org branches and version tags that sites install with `composer require drupal/deploy_steps` (assumed), so a malicious push reaches the deploy process of every site that updates.
- A5 Repository tokens: the `GITHUB_TOKEN` scopes that jobs hold, which are `contents: write` in `draft-release-notes.yml`, `security-events: write` and `id-token: write` in `audit.yml`, and `pull-requests: write` in `assign-author.yml`.

## Wanted

- W1 A fork pull request runs its code in a job that holds a secret or a write-scoped token, or gets a later privileged job to run it. Where: S5, S6. Why: P1 is the least trusted principal and reaches CI without review (assumed).
- W2 A deploy pushes a ref to `DEPLOY_REMOTE` other than an approved version tag or the current tip of the default branch or a major branch. A deploy that rewinds or overwrites a branch or tag there counts too. Where: S6. Why: A4 reaches every site that installs the module (assumed).
- W3 An upstream change that nobody reviewed runs in the deploy job, which holds `DEPLOY_SSH_KEY`: a new `drevops/eddy-tooling` release inside the constraint, or an action or image that no pin fixes. Where: S6. Why: the job can push to A4 (assumed).
- W4 Post-phase steps run after a failed `deploy:hook`, or a phase runs twice or not at all in 1 deploy, on any supported Drush version. Where: S1. Why: A2 (assumed).
- W5 A value from the deploy environment or `settings.php` reaches a shell, or changes the program or Drush command that a step runs, through `exec()` or `drush()`. Where: S3, S4. Why: site developers copy the example steps as the pattern for their own (assumed).
- W6 A step from a module that isn't enabled, or a class that doesn't implement `DeployStepInterface`, runs at deploy time. Where: S2. Why: discovery decides which code runs with A1 (assumed).

## Not wanted

## Validation

- V1 A finding names the principal, the input that principal controls, and each step from the entry point to the sink, with file and symbol (assumed).
- V2 A module finding in S1 to S4 shows an input that a principal less trusted than P5 controls. Plugin code and `settings.php` already run with the site's privileges (assumed).
- V3 A CI finding in S5 or S6 names the triggering event: a fork pull request, a same-repository pull request, a branch push, a tag push or `workflow_run`. It also names the job with its `permissions` and secrets, then the step that runs the controlled input (assumed).
- V4 Check S1 to S4 with `make test-unit` and `make test-kernel`, or `ahoy test-unit` and `ahoy test-kernel`. `tests/src/Unit/DeployStepCommandsTest.php`, `tests/src/Unit/DeployStepListenerTest.php`, `tests/src/Unit/DeployStepSubscriberTest.php` and `tests/src/Unit/DeployStepRunnerTest.php` cover the phase gating, `tests/src/Functional/DrDeployHookTest.php` runs a real `dr deploy:hook`, and `modules/deploy_steps_example/tests/src/Unit/` covers the `skip()` and the command of each example step.
- V5 The repository has no harness for the workflows, so a CI finding cites the workflow lines and the GitHub documentation of the event behavior that it relies on.

## Surfaces

### S1 Drush deploy:hook integration

- paths: `src/Drush/**`, `src/EventSubscriber/**`, `src/ConsoleDeployHookTrait.php`, `src/DeployStepRunner.php`, `deploy_steps.services.yml`
- reached by: P4
- input: the `deploy:hook` command that Drush runs, and its result or exit code
- invariants:
  - I1 Post-phase steps run only when `deploy:hook` succeeded. On Drush 12 and 13, a non-zero `ExitCodeInterface` or integer result skips them. On Drush 14 and 15, a non-zero Console exit code or an interrupting signal skips them. Enforced: `src/Drush/Commands/DeployStepCommands.php` `runPostDeploySteps()`, `isFailure()`; `src/ConsoleDeployHookTrait.php` `runPostDeploySteps()`.
  - I2 Each phase runs at most once per `deploy:hook`, because the listener ignores an `AnnotatedCommand`, which the command hooks already cover. `drush` dispatches Console events only through its own dispatcher and `dr` only through Drupal's, so the listener and the subscriber never both run. Enforced: `src/ConsoleDeployHookTrait.php` `isConsoleDeployHook()`; the `event_subscriber` tag in `deploy_steps.services.yml`.
  - I3 The phases run only around a command named exactly `deploy:hook`. Enforced: the `target: 'deploy:hook'` hook attributes in `src/Drush/Commands/DeployStepCommands.php`; `src/ConsoleDeployHookTrait.php` `isConsoleDeployHook()`.
  - I4 The runner catches no exception from `skip()` or `run()`, so a failing step stops the deploy and no later step of the phase runs. Enforced: `src/DeployStepRunner.php` `runPhase()`; `tests/src/Unit/DeployStepRunnerTest.php` `testStepFailureAborts()`.
  - I5 Step labels, plugin IDs, skip reasons and invalid phases enter the log as placeholder values, never as the message. Enforced: `src/DeployStepRunner.php` `runPhase()`, `warnInvalidPhases()`.
- sinks: `DeployStepInterface::run()` of every discovered step; the `deploy_steps` logger channel

### S2 Step discovery

- paths: `src/DeployStepManager.php`, `src/DeployStepBase.php`, `src/DeployStepInterface.php`, `src/Attribute/*.php`
- reached by: P5
- input: the `DeployStep` attributes (`id`, `label`, `weight`, `phase`) of the classes in the `Plugin/DeployStep` namespace of each enabled module, the `getWeight()` and `getPhase()` overrides of those classes, and the `hook_deploy_step_info_alter()` implementations
- invariants:
  - I6 Discovery reads only the `Plugin/DeployStep` namespace of the container's module namespaces, which list the enabled modules. Enforced: `src/DeployStepManager.php` `__construct()`.
  - I7 Only an instance of `DeployStepInterface` runs. Enforced: `src/DeployStepManager.php` `getSortedSteps()`.
  - I8 A step that extends `DeployStepBase`, has no phase in its definition and doesn't override `getPhase()` runs in the post phase, so it runs only after the deploy hooks succeed. Enforced: `src/DeployStepManager.php` `getSortedSteps()`, `hasOwnPhase()`.
- sinks: `DeployStepManager::createInstance()`; the `deploy_step_plugins` cache

### S3 Step helper API

- paths: `src/*Trait.php`
- reached by: P5 through the arguments that a step passes, P4 through the environment variables and Drush options that reach them
- input: `$command`, `$arguments`, `$inputs` and `$env` of `ExecTrait::exec()`; `$command`, `$args` and `$options` of `DrushTrait::drush()`; the variable that `EnvTrait::env()` reads; the `environment` setting that `EnvironmentTrait::environment()` reads
- invariants:
  - I9 `exec()` passes the program and each argument as separate elements of an argument list, so no shell parses them. Enforced: `src/ExecTrait.php` `exec()` (`new Process($command_line, ...)`).
  - I10 `drush()` runs the sub-command against the current site: the current site alias under `drush`, and the Drupal root and URL of the current request under `dr`. Under `dr`, it passes each argument as a separate list element after `--`, so no shell parses it and it can't become an option. Enforced: `src/DrushTrait.php` `drush()` (`Drush::aliasManager()->getSelf()`), `drCommandLine()`.
  - I11 A non-zero exit of the subprocess throws and stops the deploy. Enforced: `src/ExecTrait.php` `exec()` and `src/DrushTrait.php` `drush()` (`mustRun()`).
  - I12 `environment()` reads only `$settings['environment']`, never a process environment variable. Enforced: `src/EnvironmentTrait.php` `environment()`.
- sinks: Symfony `Process` for external programs; Drush `SiteProcess`, or Symfony `Process` under `dr`, for Drush sub-commands; standard output, which the deploy log captures

### S4 Example submodule

- paths: `modules/deploy_steps_example/**`
- reached by: P4, P5
- input: `DRUPAL_MIGRATION_SKIP`, `DRUPAL_MIGRATION_IMPORT_LIMIT` and `DRUPAL_MIGRATION_UPDATE`; `$settings['environment']` and `$settings['deploy_steps_example_command']`. The submodule runs only on a site that enables it
- invariants:
  - I13 `ImportMigrationsDeployStep` passes `migrate:import` only the fixed options `all`, `limit` and `update`. It throws on a limit that isn't a whole number and casts the rest to an integer. Enforced: `modules/deploy_steps_example/src/Plugin/DeployStep/ImportMigrationsDeployStep.php` `run()`.
  - I14 `RunExternalCommandDeployStep` runs only the file that `$settings['deploy_steps_example_command']` names, with no arguments. It skips on the `local` environment and when the setting is empty or names no file. Enforced: `modules/deploy_steps_example/src/Plugin/DeployStep/RunExternalCommandDeployStep.php` `skip()`, `run()`.
  - I15 Each Drush example step skips when the module that it checks for isn't enabled: `migrate_tools` for `ImportMigrationsDeployStep`, `search_api` for `ReindexSearchApiDeployStep`. Enforced: `ImportMigrationsDeployStep::skip()`; `modules/deploy_steps_example/src/Plugin/DeployStep/ReindexSearchApiDeployStep.php` `skip()`.
- sinks: `drush('migrate:import')`, `drush('search-api:index')`, `exec()`

### S5 Pull request and audit CI

- paths: `.github/workflows/test.yml`, `.github/workflows/audit.yml`, `.github/workflows/assign-author.yml`
- reached by: P1, P2, P3
- input: the pull request head and every file in it, including `scripts/eddy-tooling` and `composer.json`, which the `lint` and `test` jobs run; branch names; pull request metadata. `test.yml` runs on pushes and pull requests for every `[0-9]+.x` branch and on every tag push. `audit.yml` runs on pushes and pull requests for the same branches, on a weekly schedule, on `branch_protection_rule` and when a P3 starts it by hand. Renovate updates the tag and digest of `SEMGREP_IMAGE` in `audit.yml` through its `custom.regex` manager and merges the update automatically, so a new Semgrep release runs in `audit-code` with no review. The container gets the workspace mount and no token, and it writes the `semgrep.sarif` that the job uploads to code scanning
- invariants:
  - I16 The `lint` and `test` jobs, which run pull request code, hold only `contents: read`. Enforced: `.github/workflows/test.yml` `jobs.lint.permissions`, `jobs.test.permissions`.
  - I17 `audit-repository`, which holds `id-token: write` and `security-events: write` to publish the Scorecard results, runs only on events other than `pull_request`, only in the base repository, and only on the default branch. Enforced: `.github/workflows/audit.yml` `jobs.audit-repository.if`.
  - I18 `audit-code` holds `security-events: write` and runs on `pull_request` too. It runs none of the code that it checks out: CodeQL runs with `build-mode: none`, and Semgrep runs in a digest-pinned container. Semgrep gets the names of the Drupal PHP files in the pull request head as quoted arguments after `--`, so a file name can't become an option or a command. Enforced: `.github/workflows/audit.yml` `jobs.audit-code` steps.
  - I19 `assign-author`, which holds `pull-requests: write`, runs only for pull requests whose head is in the base repository and whose author isn't `renovate[bot]`. Enforced: `.github/workflows/assign-author.yml` `jobs.assign-author.if`.
  - I20 The `lint` job uses the npm cache only on push events. Enforced: `.github/workflows/test.yml` `Setup Node.js` `cache`.
  - I21 (retired)
- sinks: `./scripts/eddy-tooling` and `vendor/bin/eddy-*` (Composer installs and the site build), PHPUnit, the SARIF uploads to code scanning, the Codecov upload with `CODECOV_TOKEN`, which runs only when the `CODECOV_ENABLED` repository variable is `1`

### S6 Deploy and release pipeline

- paths: `.github/workflows/deploy.yml`, `.github/workflows/draft-release-notes.yml`, `.github/release-drafter.yml`, `scripts/eddy-tooling`, `scripts/.eddy-tooling-version`, `renovate.json`, `composer.json`
- reached by: P2, P3, P6
- input: the `workflow_run` event of a completed `Test` run (`head_branch`, `head_sha`, `event`, `head_repository`); the tested commit; tag names; the `DEPLOY_*` repository variables; the `drevops/eddy-tooling` release that Composer resolves; the Renovate pull requests that update action pins. `renovate.json` merges those pull requests automatically after a 3-day minimum release age, apart from the `deploy` group of `assign-author.yml`, `deploy.yml`, `draft-release-notes.yml` and the Scorecard action, which waits for a maintainer, and opens none for a major version. A push to any `[0-9]+.x` branch runs `Test` and then deploys through `canary`, which has no required reviewers. The `version-branches` ruleset lets only the maintain and admin roles create a `.x` branch. A `workflow_run` job always runs on the default branch. So GitHub evaluates the deployment-branch policy of `release` and `canary` against the default branch, not the tested ref. Only the expressions at `deploy.yml` lines 19-36 and the checks in `vendor/bin/eddy-deploy` gate the tested ref. `eddy-deploy` comes from the tooling release that the tested commit pins, and a release older than 1.6.0 applies none of those checks
- invariants:
  - I22 Deploy runs only after a successful `Test` run that a push to this repository started. Enforced: `.github/workflows/deploy.yml` `jobs.deploy.if` (lines 19-22).
  - I23 The default branch and a `.x` branch without a `-` deploy through `canary`. Every other ref, every version tag included, deploys through `release`, which waits for required reviewers. Enforced: `.github/workflows/deploy.yml` `jobs.deploy.environment` (lines 33-36).
  - I24 A tag deploys only when it matches `^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?$`, points at the tested commit, and that commit is an ancestor of the default branch or a `[0-9]+.x` branch. The tag deploys alone, with no branch push. Enforced: `eddy-deploy` of `drevops/eddy-tooling` `resolve_deploy_ref()`, `resolve_deploy_tag()`, with the `DEPLOY_REF` and `DEPLOY_COMMIT` that `.github/workflows/deploy.yml` `Deploy to Remote` sets.
  - I25 A branch deploys only while the tested commit is still its tip. Enforced: `eddy-deploy` of `drevops/eddy-tooling` `check_deploy_tip()`.
  - I26 Only the default branch deploys to `DEPLOY_BRANCH`, and every other branch deploys to its own name. A `DEPLOY_BRANCH` that names another branch of the repository fails the runs of the default branch and of that branch. Any branch with that name counts, so a P3 who creates one stops the `canary` deploys of the default branch until the variable changes. Enforced: `eddy-deploy` of `drevops/eddy-tooling` `resolve_deploy_ref()`.
  - I27 The deploys of 1 branch run 1 at a time, so no run pushes between the tip check and the push of another. Enforced: `.github/workflows/deploy.yml` `jobs.deploy.concurrency`.
  - I28 The deploy job holds only `contents: read`, checks out `head_sha` through the job-level `HEAD_SHA` with no stored credentials, and hands the token to git only as a header of the 1 fetch command, and only when `origin` is on the GitHub server. Enforced: `.github/workflows/deploy.yml` `jobs.deploy.permissions`, `Checkout code`; `eddy-deploy` of `drevops/eddy-tooling` `fetch_origin_branches()`, `origin_on_github()`.
  - I29 The release drafter, which holds `contents: write`, runs only for pushes to the default branch. Enforced: `.github/workflows/draft-release-notes.yml` `jobs.release-drafter.if`.
  - I30 `scripts/eddy-tooling` installs `drevops/eddy-tooling` only from the releases that the constraint in `scripts/.eddy-tooling-version` allows, and reinstalls when the SHA-256 of a local patch file changes. It stops when `composer.dev.json` declares a remote patch for `drevops/eddy-tooling` without a 64-hex `sha256` key, and composer-patches 2.x checks that key (assumed). A `file://` path counts as local. Enforced: `scripts/eddy-tooling` `manifest()`, `patch_checksums()`, `unpinned_patches()`, `is_remote()`.
- sinks: `vendor/bin/eddy-deploy` with `DEPLOY_SSH_KEY`, which pushes to `DEPLOY_REMOTE`; the draft release; the Composer install of `drevops/eddy-tooling`

## Global invariants

- G1 Every workflow sets `permissions: {}` at the top level and grants each job only its own scopes. Enforced: the top-level `permissions` of each file in `.github/workflows/`.
- G2 Every checkout sets `persist-credentials: false`, so later steps find no token in the git configuration. Enforced: each `actions/checkout` step in `.github/workflows/`.
- G3 Every third-party action is pinned to a full commit SHA, and Renovate keeps the pins when it updates them. Enforced: the `uses:` lines in `.github/workflows/`; `renovate.json` `pinDigests`.
