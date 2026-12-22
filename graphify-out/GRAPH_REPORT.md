# Graph Report - VCPDTD ANTIGRAVITY  (2026-12-22)

## Corpus Check
- 0 files · ~0 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1725 nodes · 3451 edges · 126 communities (77 shown, 49 thin omitted)
- Extraction: 94% EXTRACTED · 6% INFERRED · 0% AMBIGUOUS · INFERRED: 210 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 64
- Community 65
- Community 66
- Community 67
- Community 68
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 85
- Community 86
- Community 87
- Community 88
- Community 90
- Community 91
- Community 94
- Community 99
- Community 100
- Community 109

## God Nodes (most connected - your core abstractions)
1. `SecureSessionStore` - 37 edges
2. `updateLivePreview()` - 30 edges
3. `setupBlogAdminHandlers()` - 29 edges
4. `init()` - 29 edges
5. `saveToLocalStorage()` - 29 edges
6. `renderCurrentStep()` - 29 edges
7. `escapeHtml()` - 26 edges
8. `Qe()` - 22 edges
9. `I()` - 21 edges
10. `renderCourses()` - 20 edges

## Surprising Connections (you probably didn't know these)
- `parseOptionalExpiresAt()` --calls--> `jsonResponse()`  [INFERRED]
  api/admin_users.php → api/config.php
- `sanitizeAdminProfileInput()` --calls--> `jsonResponse()`  [INFERRED]
  api/admin_users.php → api/config.php
- `logUserAdminAudit()` --calls--> `vptGetClientIp()`  [INFERRED]
  api/admin_users.php → api/config.php
- `formatAdminUserRow()` --calls--> `resolveUserPermissions()`  [INFERRED]
  api/admin_users.php → api/permissions.php
- `recordAuditLog()` --calls--> `vptRecordAuditLog()`  [INFERRED]
  api/audit_logs.php → api/config.php

## Import Cycles
- None detected.

## Communities (126 total, 49 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.06
Nodes (86): addCatalogCourseToCurriculo(), addCourse(), addEducation(), addExperience(), addProject(), addSkill(), addSkillFromInput(), applyCurriculoTheme() (+78 more)

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (74): Ae(), At(), B(), Be(), bt(), l(), C(), Ce() (+66 more)

### Community 2 - "Community 2"
Cohesion: 0.06
Nodes (72): applyRolePermissions(), attachResumesTableListeners(), bindCourseRowActions(), checkAuthSession(), clearFailedAttempts(), deleteResumePrompt(), downloadWithAuth(), escapeHTML() (+64 more)

### Community 3 - "Community 3"
Cohesion: 0.11
Nodes (49): app, CSP_HEADER, scheduled(), AdminUserRow, base32Decode(), base64UrlDecode(), base64UrlEncode(), generateBase32Secret() (+41 more)

### Community 5 - "Community 5"
Cohesion: 0.10
Nodes (29): RFC-4180, bindAdminBlogActionEvents(), fetchAdminBlogData(), generateClientSlug(), initWordPressEditor(), insertTextAtCursor(), openAdminBlogModal(), openAdminBlogPreviewModal() (+21 more)

### Community 6 - "Community 6"
Cohesion: 0.07
Nodes (34): author, description, devDependencies, basic-ftp@^6.2.3, esbuild@^0.28.2, lucide@^1.94.0, tailwindcss@^3.4.19, keywords (+26 more)

### Community 7 - "Community 7"
Cohesion: 0.08
Nodes (29): buildCleanFaqs(), cacheCourses, cachePath, coursesJsPath, coursesJsRaw, detailsCachePath, detailsMap, endIdx (+21 more)

### Community 8 - "Community 8"
Cohesion: 0.12
Nodes (3): SecureSessionStore, LoginActivity, MainActivity

### Community 9 - "Community 9"
Cohesion: 0.10
Nodes (17): checkAdminSession(), generateToken(), getDBConnection(), jsonResponse(), requireAdmin(), requireAdminPermission(), requireAdminRead(), requireAdminWrite() (+9 more)

### Community 10 - "Community 10"
Cohesion: 0.24
Nodes (3): SystemFragment, UiHelpers, OnChipSelected

### Community 11 - "Community 11"
Cohesion: 0.13
Nodes (21): createCourseCardHtml(), fetchWithTimeout(), formatCourseVerifiedDateBr(), getCourseCertMeta(), getCourseCertStatus(), getCourseIconInfo(), getFilteredCourseTags(), handleURLParameters() (+13 more)

### Community 12 - "Community 12"
Cohesion: 0.09
Nodes (25): dependencies, bcryptjs@^3.0.3, hono@^4.7.4, @types/bcryptjs@^2.4.6, devDependencies, @cloudflare/workers-types@^4.20250409.0, typescript@^5.8.2, wrangler@^4.10.0 (+17 more)

### Community 13 - "Community 13"
Cohesion: 0.10
Nodes (20): CF_DIR, convertAndSplitInsert(), __dirname, extractInsertStatements(), FALLBACK_SQL_PATH, __filename, LIVE_DUMP_PATH, main() (+12 more)

### Community 14 - "Community 14"
Cohesion: 0.28
Nodes (4): ApiResult, CatalogFragment, CommunityFragment, MarketingFragment

### Community 15 - "Community 15"
Cohesion: 0.12
Nodes (14): appendSocialHistory(), buildBlogPostContent(), buildPostContent(), httpPostForm(), httpPostJson(), loadSocialHistory(), pickRandomContentItem(), pickRandomCourse() (+6 more)

### Community 16 - "Community 16"
Cohesion: 0.12
Nodes (21): approvedPath, auditLogPath, cacheCoursesPath, calculateJaccardSimilarity(), checkForDuplicates(), classifyCoursePricing(), fs, normalizeUrl() (+13 more)

### Community 17 - "Community 17"
Cohesion: 0.21
Nodes (22): applyBlogFilters(), applyReaderFontSize(), buildBlogPageUrl(), escapeHTML(), formatBlogPubDateHtml(), getSmartCTA(), init(), applyUrlStateAndRender() (+14 more)

### Community 19 - "Community 19"
Cohesion: 0.26
Nodes (22): authHeaders(), bindEvents(), canManage(), closeMyProfileModal(), closeUserModal(), collectPermissionsFromMatrix(), esc(), fetchAdminUsersData() (+14 more)

### Community 20 - "Community 20"
Cohesion: 0.11
Nodes (16): createTestToken(), crypto, fs, http, makeRequest(), path, runAudit(), { spawn, execSync } (+8 more)

### Community 21 - "Community 21"
Cohesion: 0.10
Nodes (15): cacheJobsPath, fs, path, projectRoot, seedJobsPath, baseDir, fs, path (+7 more)

### Community 22 - "Community 22"
Cohesion: 0.19
Nodes (19): applyAdminTheme(), collectCommandItems(), esc(), getApiBase(), getToken(), getVPT(), init(), injectQuickControlBar() (+11 more)

### Community 23 - "Community 23"
Cohesion: 0.24
Nodes (21): escapeHTML(), initStudentSession(), loadStudentDashboardData(), openStudentDashboard(), removeStudentCourse(), renderStudentCertificates(), renderStudentCoursesList(), renderStudentQuizHistory() (+13 more)

### Community 24 - "Community 24"
Cohesion: 0.16
Nodes (16): buildCertBadgeHtml(), formatCourseMetaDescription(), formatCourseTabTitle(), getCourseCertMeta(), getCourseCertStatus(), hasFreeWord(), resolveCourseCertStatus(), A() (+8 more)

### Community 25 - "Community 25"
Cohesion: 0.21
Nodes (21): buildArticleCardHTML(), buildSkeletonHTML(), escapeHTML(), filterAndSortPosts(), formatDateBR(), getArticleUrl(), getVisibleCount(), initHomeBlogCarousel() (+13 more)

### Community 26 - "Community 26"
Cohesion: 0.19
Nodes (16): applyJobsFilters(), escapeHTML(), extractIsoDate(), formatJobDateBR(), getJobValidityInfo(), init(), triggerSearch(), updateSearchClearBtn() (+8 more)

### Community 27 - "Community 27"
Cohesion: 0.12
Nodes (7): checkSlugTitleCoherence(), ensureUniqueSlug(), generateSlug(), recordSlugHistory(), saveBlogToCache(), slugExistsInStore(), syncBlogJsonStores()

### Community 28 - "Community 28"
Cohesion: 0.24
Nodes (20): detectFillerWords(), displayFeedback(), evaluateAnswer(), evaluateSTAR(), exportReportToPDF(), init(), pauseTimer(), playTimerBeep() (+12 more)

### Community 29 - "Community 29"
Cohesion: 0.11
Nodes (19): ALIAS_TO_CANONICAL, cacheCourses, cachePath, coursesJsPath, coursesJsRaw, endIdx, fs, institutionsList (+11 more)

### Community 30 - "Community 30"
Cohesion: 0.17
Nodes (19): decodeContactEntities(), fallbackCopyText(), fetchAuditLogsData(), fetchBannersData(), fetchMessagesData(), fetchRatingsData(), fetchSystemHealthData(), getActiveMessagesFilters() (+11 more)

### Community 31 - "Community 31"
Cohesion: 0.24
Nodes (17): b(), D(), ee(), j(), O(), q(), R(), re() (+9 more)

### Community 32 - "Community 32"
Cohesion: 0.13
Nodes (7): nativeShareBtn, setupCopyLinkBtn(), showArticleToast(), stopArticleSpeech(), toggleArticleSpeech(), ttsPlayBtn, ttsStopBtn

### Community 33 - "Community 33"
Cohesion: 0.11
Nodes (17): background_color, categories, description, dir, display, icons, id, lang (+9 more)

### Community 35 - "Community 35"
Cohesion: 0.12
Nodes (16): jobs, security-check, name, on, pull_request, push, branches, branches (+8 more)

### Community 36 - "Community 36"
Cohesion: 0.12
Nodes (12): backupDir, { execSync }, fs, items, now, path, projectRoot, zipPath (+4 more)

### Community 37 - "Community 37"
Cohesion: 0.31
Nodes (14): animateNumericText(), handleDeepLinkCourse(), init(), normalizeCategoryFilterSlug(), renderCategories(), renderCourses(), renderProviderOptions(), setupCascadingMenus() (+6 more)

### Community 38 - "Community 38"
Cohesion: 0.13
Nodes (6): ensureAuditLogsTable(), recordAuditLog(), getClientIp(), vptGetClientIp(), vptRecordAuditLog(), getClientIpAddress()

### Community 39 - "Community 39"
Cohesion: 0.13
Nodes (13): authCode, curriculoSrc, { execSync }, fs, gitignore, hasCorrectLgpdField, hasViewerAutoInsert, htaccess (+5 more)

### Community 40 - "Community 40"
Cohesion: 0.13
Nodes (13): crypto, files, fs, handlerHashes, ht, htaccessPath, path, publicHandlerFiles (+5 more)

### Community 41 - "Community 41"
Cohesion: 0.19
Nodes (6): blogEscape(), buildBlogPageUrl(), loadPublishedBlogPosts(), normalizeBlogListPost(), renderBlogCardHtml(), renderBlogPaginationHtml()

### Community 42 - "Community 42"
Cohesion: 0.18
Nodes (12): deploy(), { execFileSync }, fs, ftp, ftpConfig, path, uploadWithRetry(), envPath (+4 more)

### Community 43 - "Community 43"
Cohesion: 0.27
Nodes (10): formatAdminUserRow(), hasOtherActiveUserManager(), logUserAdminAudit(), parseOptionalExpiresAt(), sanitizeAdminProfileInput(), buildEmptyPermissionsMatrix(), getAdminPermissionCatalog(), getAdminPermissionPresets() (+2 more)

### Community 44 - "Community 44"
Cohesion: 0.15
Nodes (12): compilerOptions, isolatedModules, lib, module, moduleResolution, noEmit, resolveJsonModule, skipLibCheck (+4 more)

### Community 45 - "Community 45"
Cohesion: 0.19
Nodes (12): baseDir, downloadBinary(), { execSync }, fs, https, keystoreBase64, keystorePath, main() (+4 more)

### Community 46 - "Community 46"
Cohesion: 0.26
Nodes (12): buildSsrCardHtml(), certModule, coursesModule, escapeHTML(), formatCourseVerifiedDateBr(), fs, INDEX_PATH, main() (+4 more)

### Community 47 - "Community 47"
Cohesion: 0.22
Nodes (12): assert(), checkCatalogAndHtmlStatic(), fs, http, httpGet(), https, IS_LIVE, main() (+4 more)

### Community 48 - "Community 48"
Cohesion: 0.35
Nodes (10): calcularINSS(), calcularIRRF(), formatBRL(), initCltPj(), initDecimoTerceiro(), initFerias(), initHorasExtras(), initRescisao() (+2 more)

### Community 50 - "Community 50"
Cohesion: 0.23
Nodes (6): base32Decode(), checkAuthRateLimit(), clearAuthRateLimit(), getRateLimitFile(), recordAuthFailure(), verifyTotp()

### Community 51 - "Community 51"
Cohesion: 0.23
Nodes (11): downloadCover(), escapeDrawtext(), { execFileSync }, findFfmpeg(), fs, main(), path, projectRoot (+3 more)

### Community 52 - "Community 52"
Cohesion: 0.27
Nodes (11): addToRecentCourses(), clearRecentCourses(), escapeHTML(), getRecentCourses(), openShareModal(), renderRecentCourses(), renderResultsCountHeader(), renderTracks() (+3 more)

### Community 54 - "Community 54"
Cohesion: 0.25
Nodes (6): vptGetCourseCertMeta(), vptStripOfficialTags(), {closure#1}(), {closure#3}(), getCourseCategoryName(), normalizeCourseCategory()

### Community 55 - "Community 55"
Cohesion: 0.25
Nodes (8): assert, fs, path, readJson(), readText(), ROOT, runChecks(), vm

### Community 56 - "Community 56"
Cohesion: 0.22
Nodes (7): https, req, createTestToken(), crypto, https, makeHttpsRequest(), runProductionAudit()

### Community 57 - "Community 57"
Cohesion: 0.18
Nodes (10): after, afterIdx, before, fs, jsContent, jsPath, markerIdx, path (+2 more)

### Community 58 - "Community 58"
Cohesion: 0.29
Nodes (11): checkIfNeedsMoreCourses(), createCourseSkeletonHtml(), getCanonicalInstitutionName(), getFilteredCourses(), getInstitutionLookup(), loadMoreCourses(), normalizeSearchText(), scoreCourseSearchMatch() (+3 more)

### Community 59 - "Community 59"
Cohesion: 0.40
Nodes (10): finishQuiz(), init(), loadSavedResult(), normalizeAreaResult(), renderQuestionStep(), renderResultView(), restartQuiz(), setupEventListeners() (+2 more)

### Community 60 - "Community 60"
Cohesion: 0.20
Nodes (7): courses, coursesPath, detailedMap, fs, outputPath, path, PROVIDER_INFO

### Community 61 - "Community 61"
Cohesion: 0.20
Nodes (9): byId, cacheById, cacheCourses, coursesModule, details, errors, fs, path (+1 more)

### Community 62 - "Community 62"
Cohesion: 0.22
Nodes (7): saveFavorites(), setupLGPD(), saveConsent(), updateGoogleConsent(), setupStudentHeaderLogout(), updateFavoritesBadge(), updateStudentUI()

### Community 63 - "Community 63"
Cohesion: 0.31
Nodes (8): downloadBinary(), fs, https, main(), options, path, requestGetJson(), requestPost()

### Community 64 - "Community 64"
Cohesion: 0.47
Nodes (8): fetchLinkCheckerReport(), fetchSocialAutopostConfig(), formatSocialStatusBadge(), getSocialAdminToken(), loadSocialPreviewAndRender(), renderLinkCheckerReport(), socialEscapeHtml(), socialNotify()

### Community 65 - "Community 65"
Cohesion: 0.36
Nodes (8): applyJobsFilters(), getJobModalityLabel(), getJobTypeBadgeClass(), getJobTypeLabel(), initJobsModule(), openJobModal(), renderJobsGrid(), trackJobClick()

### Community 66 - "Community 66"
Cohesion: 0.31
Nodes (8): applyTheme(), initDarkMode(), setupVisualAccessibilityWidget(), closePanel(), openPanel(), togglePanel(), toggleHighContrast(), updateVisualAccessibilityUI()

### Community 67 - "Community 67"
Cohesion: 0.50
Nodes (6): vptExtractAuthorBaseName(), vptFormatPublicAdminAuthor(), vptGetLegacyEditorialAuthors(), vptGetPublicEditorialTeam(), vptNormalizeAuthorMatch(), vptResolveArticleAuthor()

### Community 68 - "Community 68"
Cohesion: 0.43
Nodes (7): vptFormatCourseVerifiedDate(), vptNormalizeVerifiedIso(), vptGetAllPublishedTracks(), vptGetTracksCatalog(), vptLoadBlogPostsMap(), vptLoadCoursesMap(), vptResolveTrack()

### Community 71 - "Community 71"
Cohesion: 0.39
Nodes (5): vptFindInstitutionBySlug(), vptGetAllInstitutionsSummary(), vptGetTopInstitutionsEditorial(), vptLoadAllCoursesForInstitutions(), vptSlugifyInstitution()

### Community 75 - "Community 75"
Cohesion: 0.25
Nodes (7): interval, updates, directory, open-pull-requests-limit, package-ecosystem, schedule, version

### Community 78 - "Community 78"
Cohesion: 0.48
Nodes (5): initAdminSeoPanel(), renderSeoKeywordsTable(), renderSeoPagesTable(), setupSeoCsvExport(), setupSerpPreviewControls()

### Community 79 - "Community 79"
Cohesion: 0.33
Nodes (7): attachCourseCardListeners(), copyTextToClipboard(), fallbackCopyText(), getSessionTrafficOrigin(), speakText(), toggleCourseCardExpansion(), trackAnalyticsEvent()

### Community 80 - "Community 80"
Cohesion: 0.29
Nodes (5): downloadCards, filterButtons, mobileClose, mobileDrawer, mobileToggle

### Community 81 - "Community 81"
Cohesion: 0.33
Nodes (6): vptDecryptSecret(), vptEncryptSecret(), vptGetEncryptionKey(), vptSecret(), getSocialConfig(), saveSocialConfig()

### Community 83 - "Community 83"
Cohesion: 0.40
Nodes (6): applyFontSize(), changeFontSize(), loadPersistedData(), normalizeCourseCategorySlug(), normalizeCourseRecord(), resetFontSize()

### Community 84 - "Community 84"
Cohesion: 0.33
Nodes (4): categories, institutions, localCourses, tracks

### Community 85 - "Community 85"
Cohesion: 0.33
Nodes (4): categories, institutions, localCourses, tracks

### Community 86 - "Community 86"
Cohesion: 0.60
Nodes (5): applyTheme(), init(), initDarkMode(), initIcons(), initMobileNav()

### Community 87 - "Community 87"
Cohesion: 0.67
Nodes (5): ensureContainer(), initWidget(), mount(), patchVlibrasAspectRatio(), watchVlibrasMount()

### Community 91 - "Community 91"
Cohesion: 0.40
Nodes (3): CAREER_AREAS, CAREER_QUESTIONS, MAX_THEORETICAL_SCORES

### Community 94 - "Community 94"
Cohesion: 0.83
Nodes (3): createBanner(), dismissBanner(), gtag()

## Knowledge Gaps
- **2 isolated node(s):** `RFC-6238`, `RFC-4180`
  These have ≤1 connection - possible missing edges. (Counts symbols only; 609 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **49 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `SecureSessionStore` connect `Community 8` to `Community 4`, `Community 10`, `Community 14`?**
  _High betweenness centrality (0.004) - this node is a cross-community bridge._
- **Are the 9 inferred relationships involving `setupBlogAdminHandlers()` (e.g. with `closeBlogImportModal()` and `closeBlogModal()`) actually correct?**
  _`setupBlogAdminHandlers()` has 9 INFERRED edges - model-reasoned connections that need verification._
- **What connects `RFC-6238`, `RFC-4180` to the rest of the system?**
  _2 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.06398046398046398 - nodes in this community are weakly interconnected._
- **Why does `basic-ftp` connect `Community 6` to `Community 42`?**
  _High betweenness centrality (0.002) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.06456908344733242 - nodes in this community are weakly interconnected._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.061416397296503084 - nodes in this community are weakly interconnected._