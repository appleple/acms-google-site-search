# Google Site Search

Google の Agent Search（旧 Vertex AI Search / Discovery Engine API）を利用して、a-blog cms でサイト内検索をします。

`Json_2Tpl` による「[Custom Search API との連携](https://developer.a-blogcms.jp/document/externalservice/custom-search-api.html)」で利用する Google Custom Search JSON API は、[**2027-01-01 に終了**](https://developers.google.com/custom-search/v1/overview?hl=ja)します。検索結果は旧 Custom Search JSON API と同じ変数名で出力するので、既存の検索テンプレートはモジュール名の差し替えを中心に移行できます。

## 動作環境

- a-blog cms: Ver. 3.2.29以降の3.2.x (3.3+ not tested yet)
- PHP: 8.1 – 8.5 (8.6+ not tested yet)
- OpenSSL（PHP Extension。standard モードでアクセストークンを取得するときに利用する）

## ダウンロード

[Google Site Search](https://github.com/appleple/acms-google-site-search/releases/latest/download/GoogleSiteSearch.zip)

zip を展開し、`GoogleSiteSearch` ディレクトリを `extension/plugins/` に設置します。

## できること

| 機能 | 説明 |
| --- | --- |
| 検索モジュール | 標準テンプレート用の `GoogleSiteSearch`、Twig テンプレート用の `V2_GoogleSiteSearch` |
| 旧変数との互換 | `items` / `htmlTitle` / `link` / `snippet` / `queries.nextPage` / `searchInformation.totalResults` / `spelling.correctedQuery` など |
| ページャー | `start`（1 始まり）を Google の `offset`（0 始まり）に変換。ページ番号の一覧 `pager.pages` も出力する |
| 2 つの接続方式 | **lite**（API キー・searchLite）と **standard**（サービスアカウント・search） |
| 検索オプション | スペル訂正（自動 / 提案のみ / 無効）、SafeSearch、国コード |
| エラーの区別 | 「0 件」と「失敗」をテンプレートで区別できる（`searchStatus` と `error.code`） |
| キャッシュ | 結果を一定時間キャッシュ。上限超過のときは古いキャッシュを返す |

## セットアップ（lite モード・API キー）

公開ウェブサイトの検索であれば、こちらで十分です。

1. Google 公式の手順「[検索アプリを作成する](https://docs.cloud.google.com/generative-ai-app-builder/docs/migrate-from-cse?hl=ja#create-app)」に沿って、アプリとデータストアを作成します。
   - Enterprise edition features をあとからオンにした場合、反映まで数分かかり、その間は成功と失敗（`failed_precondition`）が交互に起きることがあります。
2. Google 公式の手順「[検索アプリをデプロイする（API キー）](https://docs.cloud.google.com/generative-ai-app-builder/docs/migrate-from-cse?hl=ja#api-key-deploy)」に沿って、API キーを作成します。`searchLite` の呼び出しはこのプラグインが行うので、必要な作業は API キーの作成までです。
   - API キーの制限は、「API の制限」で Discovery Engine API のみに制限し、「アプリケーションの制限」で Web サーバーの **IP アドレス**を指定することを推奨します。ウェブサイト（リファラー）の制限を設定すると、サーバーからの検索が失敗します。
3. a-blog cms の管理画面で Google Site Search をインストールし、利用するブログで有効にします。
4. 管理画面の「Google Site Search」の設定ページで、プロジェクト ID・アプリ ID・API キーを入力して保存します。
5. 検索テンプレートのモジュール名を差し替えます（「テンプレートの移行」を参照）。

## セットアップ（standard モード・サービスアカウント）

API キーではなくサービスアカウントで認証したい場合や、Google が推奨する `search` メソッドを利用する場合はこちらです。

検索の対象は lite と同じく、ウェブサイトのデータストアです。リンクが `http` / `https` でない結果（Cloud Storage のファイルなど）は出力しません。また、サービスアカウントの権限で検索するため、閲覧者ごとに結果を出し分けることはできません。

1. lite の手順 1 と同じく、アプリとデータストアを作成します。
2. Google 公式の手順に沿って[サービスアカウントを作成し](https://docs.cloud.google.com/iam/docs/service-accounts-create?hl=ja)、[JSON キーをダウンロード](https://docs.cloud.google.com/iam/docs/keys-create-delete?hl=ja)します。ロールは Discovery Engine 閲覧者（`roles/discoveryengine.viewer`）で十分です。
3. JSON キーを設置します。認証に利用するため、**公開ディレクトリの外**に設置することを推奨します（例: `/home/example/private/google-site-search.json`）。公開ディレクトリ（a-blog cms の設置ディレクトリ）の中に設置する場合は、`.htaccess` などでブラウザから読めないようにしてください（a-blog cms の `private/` には `Deny from all` を書いた `htaccess.txt` が同梱されており、`.htaccess` として設置すると配信を止められます）。
4. 設定ページで「認証の方式」を「サービスアカウント（search）」にし、「サービスアカウントの鍵」に JSON キーのフルパスを入力します。

アクセストークンは有効期限の 5 分前まで再利用します。

### 環境変数で指定する

API キーとサービスアカウントキーのパスは、管理画面に保存せず環境変数でも指定できます。環境変数が存在する場合は、設定ページの値より優先されます。

| 環境変数 | 内容 |
| --- | --- |
| `GOOGLE_SITE_SEARCH_API_KEY` | API キー（lite） |
| `GOOGLE_SITE_SEARCH_SERVICE_ACCOUNT_PATH` | サービスアカウントキーのパス（standard） |

## 設定項目

接続先と認証情報は Google Site Search の設定ページ（ブログごと）で、検索結果の表示の条件はモジュール ID の編集画面の「表示設定」で設定します。

### 設定ページ（ブログごと）

コンフィグセットの割り当てに関係なく、設定ページの値を利用します。

| 項目 | キー | デフォルト値 | 説明 |
| --- | --- | --- | --- |
| 認証の方式 | `google_site_search_mode` | `lite` | `lite`（API キー）/ `standard`（サービスアカウント） |
| プロジェクト ID | `google_site_search_project_id` | | 必須 |
| アプリ ID | `google_site_search_engine_id` | | 必須 |
| ロケーション | `google_site_search_location` | `global` | `global` / `us` / `eu`。アプリを作成した場所に合わせる |
| serving config | `google_site_search_serving_config` | `default_search` | |
| API キー | `google_site_search_api_key` | | lite で必須 |
| サービスアカウントの鍵 | `google_site_search_service_account_path` | | standard で必須。JSON キーのフルパス |
| キャッシュ（秒） | `google_site_search_cache_ttl` | `0` | 0〜86400。0 はキャッシュしない。本体のモジュールキャッシュ（初期設定ではデータベース）に保存する |
| タイムアウト（秒） | `google_site_search_timeout` | `10` | 1〜60 |

### モジュール ID の「表示設定」

空欄の項目はデフォルト値になります。モジュール ID を指定せずに設置したモジュール（id のない `BEGIN_MODULE GoogleSiteSearch` や、id を指定しない `module('V2_GoogleSiteSearch')`）は、すべてデフォルト値で検索します。条件を変更する場合は、モジュール ID を作成します。ルールごとのモジュール ID の設定にも対応します。

「条件設定」のキーワードは**グローバル**にします。ローカルのままだと、URL のキーワードではなくモジュール ID に固定したキーワード（空欄）で検索するため、何も表示されません。このモジュールが利用する引数はキーワードのみのため、モジュール ID の編集画面では、それ以外の引数の欄がグレーになります。

| 項目 | キー | デフォルト値 | 説明 |
| --- | --- | --- | --- |
| 1 ページの件数 | `google_site_search_page_size` | `10` | 1〜25（Google の基本インデックスの上限） |
| 最大ページ数 | `google_site_search_max_pages` | `10` | 1〜100。これより先のページへのリンクを出力しない |
| スペル訂正 | `google_site_search_spell_correction` | `auto` | `auto`（訂正して検索）/ `suggestion`（提案のみ）/ `off` |
| SafeSearch | `google_site_search_safe_search` | `off` | `on` で有効 |
| 国コード | `google_site_search_country_code` | | 2 文字（例: `jp`） |

## テンプレートの移行

### 標準テンプレート

`Json_2Tpl` を `GoogleSiteSearch` に書き換えます。モジュール ID に設定していた API の URL は不要になります。キーワードは URL コンテキスト（`%{KEYWORD}`）またはクエリ文字列の `keyword`、ページはクエリ文字列の `start` から取得します。

```html
<!-- BEGIN_MODULE GoogleSiteSearch -->

<!-- BEGIN error -->
<p>検索に失敗しました。時間をおいてお試しください。（{code}）</p>
<!-- END error -->

<!-- BEGIN spelling -->
<p>もしかして: {correctedQuery}</p>
<!-- END spelling -->

<!-- BEGIN searchInformation -->
<p>約 {formattedTotalResults} 件</p>
<!-- END searchInformation -->

<!-- BEGIN notFound -->
<p>「{searchTerms}」に一致するページは見つかりませんでした。</p>
<!-- END notFound -->

<!-- BEGIN items:loop -->
<article>
  <!-- BEGIN_IF [{image}/nem] --><img src="{image}" alt=""><!-- END_IF -->
  <h2><a href="{link}">{htmlTitle}[raw]</a></h2>
  <p>{htmlSnippet}[raw]</p>
  <p>{displayLink}</p>
</article>
<!-- END items:loop -->

<!-- BEGIN queries -->
<!-- BEGIN previousPage:loop -->
<a href="?keyword={encodedSearchTerms}&start={startIndex}">前へ</a>
<!-- END previousPage:loop -->
<!-- BEGIN nextPage:loop -->
<a href="?keyword={encodedSearchTerms}&start={startIndex}">次へ</a>
<!-- END nextPage:loop -->
<!-- END queries -->

<!-- BEGIN pager -->
<!-- BEGIN pages:loop -->
<!-- BEGIN_IF [{isCurrent}/nem] -->
<span>{page}</span>
<!-- ELSE -->
<a href="?keyword={encodedSearchTerms}&start={startIndex}">{page}</a>
<!-- END_IF -->
<!-- END pages:loop -->
<!-- END pager -->

<!-- END_MODULE GoogleSiteSearch -->
```

旧テンプレートとの違い:

- 画像は `pagemap` を参照しなくても `{image}`（og:image、存在しない場合は cse_image）で取得できます。`pagemap` が存在する場合は、そのまま出力されます。
- `htmlTitle` / `htmlSnippet` / `htmlFormattedUrl` は `<b>` と `<br>` 以外のタグを除去した HTML のため、`[raw]` で出力しても問題ありません。
- ブロックの中に、ルートの変数（`{keyword}` / `{searchStatus}`）を記述しないでください。標準テンプレートのエンジンは、ルートで値が決まった変数を含むブロックを、そのブロックが出力対象でなくても表示します。`notFound` の中では `{searchTerms}` を利用します（ブロックの外では `%{KEYWORD}` も利用できます）。
- 真偽値（`isCurrent` / `isApplied` / `isStale`）は、標準テンプレートでは真が `1`、偽が空文字で出力されます。条件は `[{isCurrent}/nem]` のように記述します。
- ページ送りのリンクのキーワードは、URL エンコード済みの `{encodedSearchTerms}` で出力します。`%{KEYWORD}` には校正オプションが効かず、`{searchTerms}[urlencode]` は先に HTML エスケープされるため、どちらも `&` などを含むキーワードでリンクが壊れます。
- 複数ワードを URL エンコードするための `API_KEYWORD` の Hook は不要です（キーワードは JSON の本文で送信するため）。

### Twig テンプレート

```twig
{% set search = module('V2_GoogleSiteSearch') %}

{% if search.searchStatus == 'error' %}
  <p>検索に失敗しました。（{{ search.error.code }}）</p>
{% elseif search.searchStatus == 'empty' %}
  <p>「{{ search.keyword }}」に一致するページは見つかりませんでした。</p>
{% endif %}

{% for item in search.items ?? [] %}
  <h2><a href="{{ item.link }}">{{ item.htmlTitle|raw }}</a></h2>
  <p>{{ item.htmlSnippet|raw }}</p>
{% endfor %}

{% for page in search.pager.pages ?? [] %}
  {% if page.isCurrent %}
    <span>{{ page.page }}</span>
  {% else %}
    <a href="?keyword={{ search.keyword|url_encode }}&start={{ page.startIndex }}">{{ page.page }}</a>
  {% endif %}
{% endfor %}
```

## 出力する変数

| 変数 | 内容 |
| --- | --- |
| `keyword` | 検索キーワード（空白を整え、200 文字まで） |
| `searchStatus` | `idle`（キーワード無し）/ `success` / `empty`（0 件）/ `error` |
| `error.code` | 失敗の種類（下表） |
| `isStale` | 上限超過のため古いキャッシュを返したとき `true` |
| `items[]` | `index` / `title` / `htmlTitle` / `link` / `displayLink` / `formattedUrl` / `htmlFormattedUrl` / `snippet` / `htmlSnippet` / `image` / `pagemap` |
| `items[].pagemap` | Google が返したページの付加情報。`cse_image[]`（`src`）/ `cse_thumbnail[]`（`src` / `width` / `height`）/ `metatags[]`（`og:title` / `og:description` / `og:image` など） |
| `notFound.searchTerms` | 0 件のときのみ出力される（中身は検索キーワード） |
| `searchInformation` | `totalResults` / `formattedTotalResults`（Google の推定値） |
| `queries.request[]` | `searchTerms` / `startIndex` / `count` / `totalResults` |
| `queries.previousPage[]` / `queries.nextPage[]` | `searchTerms` / `encodedSearchTerms`（URL エンコード済み） / `startIndex` / `count`。前後のページが存在するときのみ出力される |
| `pager.pages[]` | `page` / `encodedSearchTerms`（URL エンコード済み） / `startIndex` / `isCurrent`（最大 10 件、最大ページ数まで） |
| `spelling` | `correctedQuery` / `htmlCorrectedQuery` / `isApplied`（スペル訂正があったときのみ） |

リンクは `http` / `https` の URL のみを出力します。

`pagemap` の中身はページによって異なります。`metatags[]` は、ページのメタタグの `name` / `property` の値がそのまま変数名になり、存在するものだけ出力されます。

```html
<!-- 標準テンプレート（items:loop の中） -->
<!-- BEGIN pagemap -->
<!-- BEGIN metatags:loop -->
<p>{og:description}</p>
<!-- END metatags:loop -->
<!-- END pagemap -->
```

```twig
{# Twig: 変数名に : を含むため、[] で取り出す #}
{% for meta in item.pagemap.metatags ?? [] %}
  <p>{{ meta['og:description'] ?? '' }}</p>
{% endfor %}
```

### エラーコード

| コード | 意味 |
| --- | --- |
| `config_error` | 設定の不足・誤り（ID の形式、API キー・サービスアカウントキーが存在しない、キーのファイルを読み込めないなど） |
| `failed_precondition` | lite で公開ウェブサイト以外のエンジンを指定したなど、Google 側の前提条件を満たしていない |
| `quota_exceeded` | 上限超過（検索は 300 回/分）。キャッシュが存在する場合は古い結果を返し、`isStale` を付与する |
| `auth_error` | API キー・サービスアカウントの認証や権限の失敗 |
| `invalid_argument` | リクエストの値が不正 |
| `not_found` | プロジェクト・エンジン・サービング設定が見つからない |
| `http_error` | 上記以外の HTTP エラー |
| `network_error` | 接続できない・タイムアウト |
| `invalid_response` | Google の応答を解析できない |
| `unexpected_error` | 処理中の想定外のエラー |

失敗は監査ログに記録します（`quota_exceeded` は NOTICE、それ以外は WARNING）。同じブログ・同じ種類の失敗は 10 分に 1 件のみ記録し、通知メールが大量に送信されないようにしています。

## セキュリティ

- API キーはサーバー側でのみ利用し、検索ページのテンプレートやブラウザには出力しません。設定ページ（ブログの管理者のみアクセスできます）では、保存済みの値を伏せ字で表示します。管理画面に保存したくない場合は環境変数で指定してください。
- API キーが漏れると、第三者がお客様の課金で検索できます。API の制限と IP アドレス制限を必ず設定してください。
- サービスアカウントキーは公開ディレクトリの外に設置することを推奨します。中に設置する場合は、`.htaccess` などでブラウザから読めないようにしてください。
- 検索のたびの `userPseudoId` には、セッション Cookie のハッシュ（存在しない場合は `anonymous`）を利用します。Cookie を新しく発行することはありません。

## アンインストール

アンインストールすると、全ブログの設定（`google_site_search_` で始まるコンフィグ）を削除します。テーブルは作成しません。

## 開発

`src/` が本体で、`extension/plugins/GoogleSiteSearch/` に設置します（同梱の `docker-compose.yml` はマウントしています）。

```
src/
├── ServiceProvider.php          # 設定ページ・モジュール選択肢・表示設定・JS の登録、アンインストール
├── assets/module-edit.js        # モジュール ID の編集画面に、利用する引数（キーワード）を登録する
├── GET/GoogleSiteSearch.php    # 標準テンプレート用モジュール
├── Modules/Get/V2/GoogleSiteSearch.php  # Twig 用モジュール
├── Services/                    # 検索の本体（単体テストの対象）
│   ├── SearchRunner.php         # a-blog cms のグローバル状態に触れる入口
│   ├── SearchService.php        # キャッシュとエラーの扱い
│   ├── Driver/                  # LiteDriver（searchLite）/ StandardDriver（search）
│   ├── Auth/                    # サービスアカウントのアクセストークン
│   ├── LegacyResponseMapper.php # 応答を旧 CSE の変数名にする
│   └── …
└── template/
    ├── admin/main.twig          # 設定ページ
    ├── admin/module/select.html # モジュール ID の選択肢（admin-module-select）
    ├── admin/module/config/     # モジュール ID の「表示設定」（admin-module-config-*）
    └── acms-code/               # 変数表とスニペット
```

```bash
composer install
composer lint      # PHP_CodeSniffer
composer analyse   # PHPStan（level max）
composer test      # PHPUnit
composer check     # 上の 3 つ
```

PHPStan の `scanDirectories` と PHPUnit の `ACMS_ROOT` は、a-blog cms 本体の場所に合わせてください（ローカルでの上書きは git 管理外の `phpstan.neon` に記述できます）。

### リリース

バージョンは `src/ServiceProvider.php` の `$version` で管理し、Git のタグとそろえます。

```bash
composer package             # build/GoogleSiteSearch.zip を作成する
composer release:patch       # バージョンを上げてコミット・タグ付け（minor / major も利用可能）
git push --follow-tags       # release.yml がテストに通ったことを確かめ、zip を GitHub Release に公開
```

未コミットの変更が存在する場合、`composer release:*` は中断されます。

## ライセンス

MIT License（[LICENSE](LICENSE)）
