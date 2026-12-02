@echo off
setlocal
REM Stoots website - Git commit + tag script (Windows)
REM Commits whatever's staged/unstaged and tags it with the version currently in VERSION.md, read dynamically so
REM this script never goes stale the way a hardcoded version number does.
REM
REM Before the first stable release (now): SemVer 0.x.y, each higher than the last. From the first stable release
REM on: Date Versioning (YY.MM.DD, -1, -2... for later releases the same UTC day, never a future date, see
REM https://datevers.ing). No 1.0.0, and no going back to SemVer once a Date Version is tagged.
REM
REM Releases are made on test (or a branch off it): staging and main only change through pull requests,
REM test -> staging -> main, so this refuses to run on either of them. It never pushes: it prints the commands.

set "DIR=%~dp0"
cd /d "%DIR%"
set /p VERSION=<"%DIR%VERSION.md"

REM Works on a brand-new repository too (no commits yet), where HEAD doesn't name a commit.
set "BRANCH="
for /f "delims=" %%b in ('git symbolic-ref --short -q HEAD') do set "BRANCH=%%b"
if "%BRANCH%"=="main" goto wrongbranch
if "%BRANCH%"=="staging" goto wrongbranch
goto branchok
:wrongbranch
echo You're on %BRANCH%. Releases are made on test, then go test -^> staging -^> main through pull requests: git switch test
exit /b 1
:branchok

REM Exit codes: 0 ok, 1 invalid, 2 future date, 3 past date (warn), 4 SemVer after Date Versioning, 5 lower than latest
powershell -NoProfile -Command "$v = '%VERSION%'.Trim(); $sem = '^0\.(0|[1-9]\d*)\.(0|[1-9]\d*)$'; $dat = '^\d{2}\.(0[1-9]|1[0-2])\.(0[1-9]|[12]\d|3[01])(-[1-9]\d*)?$'; $tags = @(git tag --list 'v*' | ForEach-Object { $_.Substring(1) }); $key = { param($x) if ($x -match $sem) { $p = $x.Split('.'); [long]$p[1] * 1000000 + [long]$p[2] } else { $p = $x.Split('-'); $n = 0; if ($p.Count -gt 1) { $n = [long]$p[1] }; [long]($p[0].Replace('.', '')) * 1000 + $n } }; $dates = @($tags | Where-Object { $_ -match $dat }); $sems = @($tags | Where-Object { $_ -match $sem }); if ($v -match $sem) { if ($dates.Count -gt 0) { exit 4 }; if ($tags -notcontains $v) { foreach ($t in $sems) { if ((& $key $t) -gt (& $key $v)) { exit 5 } } }; exit 0 }; if ($v -notmatch $dat) { exit 1 }; $d = $v.Split('-')[0]; $p = [DateTime]::MinValue; if (-not [DateTime]::TryParseExact($d, 'yy.MM.dd', [Globalization.CultureInfo]::InvariantCulture, 'None', [ref]$p)) { exit 1 }; $t = [DateTime]::UtcNow.ToString('yy.MM.dd'); if ($d -gt $t) { exit 2 }; if ($tags -notcontains $v) { foreach ($x in $dates) { if ((& $key $x) -gt (& $key $v)) { exit 5 } } }; if ($d -lt $t) { exit 3 }; exit 0"
if errorlevel 5 (
    echo VERSION.md holds %VERSION%, which is lower than the latest release. Run ./commit.sh --next in Git Bash for the next version.
    exit /b 1
) else if errorlevel 4 (
    echo VERSION.md holds %VERSION%, but this project has already moved to Date Versioning. It can't go back to SemVer.
    exit /b 1
) else if errorlevel 3 (
    echo Warning: VERSION.md is dated before today ^(UTC^). Releasing today? Use today's date.
) else if errorlevel 2 (
    echo VERSION.md holds %VERSION%, which is dated in the future ^(UTC^). Date Versions can't be.
    exit /b 1
) else if errorlevel 1 (
    echo VERSION.md holds %VERSION%, which is neither a pre-stable SemVer version ^(0.x.y^) nor a Date Version ^(YY.MM.DD or YY.MM.DD-N^). There is no 1.0.0: the first stable release is a Date Version.
    exit /b 1
)

git add -A
REM config.php holds the server's own settings and is never committed (it's gitignored; this is the backstop).
git diff --cached --name-only | findstr /x "config.php" >nul
if not errorlevel 1 goto configphp
git ls-files --error-unmatch config.php >nul 2>&1
if not errorlevel 1 goto configphp
goto commit
:configphp
git reset -q -- config.php >nul 2>&1 || git rm -q --cached config.php >nul 2>&1
echo config.php is never committed, so nothing was. Check it is in .gitignore ^(and run git rm --cached config.php if git already tracks it^), then try again.
exit /b 1

:commit
git rev-parse -q --verify HEAD >nul 2>&1
if errorlevel 1 goto docommit
git diff --cached --quiet
if errorlevel 1 goto docommit
echo Nothing to commit - tagging the current HEAD as v%VERSION%.
goto tag
:docommit
git commit -m "Release v%VERSION%" -m "See CHANGELOG.md for details."
if errorlevel 1 exit /b 1

:tag
git rev-parse -q --verify "refs/tags/v%VERSION%" >nul 2>&1
if errorlevel 1 (
    git tag -a "v%VERSION%" -m "Stoots website v%VERSION%"
    echo Tagged v%VERSION%.
) else (
    echo Tag v%VERSION% already exists - skipping.
)

echo Push with: git push origin %BRANCH% --tags
echo Then open a pull request into staging: gh pr create --base staging --head %BRANCH%
echo Once staging is checked, open one from staging into main: gh pr create --base main --head staging
