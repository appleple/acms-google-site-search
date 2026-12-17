/**
 * モジュール ID の編集画面で使う、Google Site Search のモジュールの宣言。
 *
 * 使う引数がキーワードだけであることを、本体の引数ガイダンス（ACMS.Config.Admin.argGuidance）に登録する。
 * 選択したモジュールに合わせて欄をグレーにするのは本体の処理で、ここでは宣言だけをする。
 *
 * Why not すぐに登録する: ACMS.Config.Admin を定義する config.js は非同期に読み込まれ、この JS が先に動くと
 * 登録先が無いため。ACMS.Ready は config.js のあと、本体が欄をグレーにする前に呼ばれる。
 */
window.ACMS?.Ready?.(() => {
  const argGuidance = window.ACMS.Config?.Admin?.argGuidance;
  if (!argGuidance) {
    return;
  }
  ['GoogleSiteSearch', 'V2_GoogleSiteSearch'].forEach((name) => {
    argGuidance[name] = ['keyword'];
  });
});
