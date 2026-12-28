# DBA Performance Center

The existing Laravel 13 / Yajra OCI8 application now has five main views: Performance Overview, SQL Diagnostics, SQL Optimization, Database Monitoring, and Reports & Export. The original standard and optimized COMMANDES pages remain available. No migration or index is run by an HTTP request.

Configure `DB_CONNECTION=oracle`, `DB_HOST`, `DB_PORT`, `DB_SERVICE_NAME`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`; keep credentials out of source control. This Windows workstation needs `$env:TNS_ADMIN=(Resolve-Path .oracle-net).Path` before `php artisan serve`. `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync` remain in use. On PowerShell, use `npm.cmd run build` if `npm.ps1` is blocked.

Overview uses cumulative SELECT cursor counters in `V$SQL` for the connected schema. Its trend is made from verified benchmark medians saved in the browser session, so it is empty until a comparison runs. Diagnostics uses `EXPLAIN PLAN` for estimates and `DBMS_XPLAN.DISPLAY_CURSOR` for actual execution. Optimization warms each variant, alternates three timed page queries per variant, checks full result equality with `MINUS` and checks page order. V$SQL CPU, read, and row counters cover four executions per cursor, including warmup. Reports and CSV export contain only equal-result comparisons kept in the current session (maximum ten). CSV is available; PDF export is not installed.

Read privileges by feature:

| Feature | Oracle access |
| --- | --- |
| Overview SQL metrics | `SELECT` on `V_$SQL` |
| Actual plans and comparison | `SELECT` on `V_$SQL`, `V_$SQL_PLAN`, `V_$SQL_PLAN_STATISTICS_ALL`; `EXECUTE` on `DBMS_XPLAN` |
| Sessions and database state | `SELECT` on `V_$SESSION`, `V_$DATABASE`, `V_$VERSION` |
| Capacity and CPU | `SELECT` on `DBA_TABLESPACE_USAGE_METRICS`, `DBA_DATA_FILES`, `V_$SYSMETRIC` |

Unavailable sources show `N/A`. The connected `SYSTEM` schema returned the verified views, but the current host CPU sample returned no row.

Workshop flow: open Overview, inspect the live Oracle identity and cursor KPIs, analyze a COMMANDES day in Diagnostics, compare the same day in Optimization, inspect both actual plans, then export the saved comparison from Reports. The employee query scenario was removed; optimization scenarios use the verified COMMANDES schema. Index DDL is a separate DBA action.
