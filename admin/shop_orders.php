<?php
/**
 * 商城订单管理
**/
include("../includes/common.php");
$title = '商城订单管理';
include './head.php';
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
if (empty($_SESSION['shop_csrf_token'])) {
    $_SESSION['shop_csrf_token'] = random(32);
}
$csrf_token = $_SESSION['shop_csrf_token'];
?>
<div class="container-fluid">
  <div class="col-md-12 center-block">
    <div class="alert alert-info shop-summary" id="shop-summary">正在加载商城订单概况...</div>
    <div class="list-read-status" data-list-status="#ordersTable" role="status" aria-live="polite"><span>正在查询列表…</span> <button type="button" class="btn btn-default btn-sm">刷新</button></div>
    <div id="toolbar" class="shop-order-toolbar list-toolbar">
      <form class="form-inline" onsubmit="return searchOrders()">
        <div class="form-group">
          <label class="sr-only" for="shop-search-field">搜索字段</label>
          <select id="shop-search-field" class="form-control" name="search_field">
            <option value="pay_trade_no">支付单号（精确）</option>
            <option value="shop_trade_no">商城单号（精确）</option>
            <option value="merchant_uid">商户 UID</option>
            <option value="goods_name">商品名称</option>
            <option value="buyer_contact">联系方式（精确）</option>
            <option value="all">全部字段（较慢）</option>
          </select>
        </div>
        <div class="form-group"><label class="sr-only" for="shop-search-keyword">关键词</label><input id="shop-search-keyword" type="text" class="form-control" name="keyword" maxlength="255" placeholder="输入完整支付单号"></div>
        <div class="form-group filter-more">
          <select class="form-control" name="pay_status">
            <option value="-1">全部支付状态</option>
            <option value="0">未支付</option>
            <option value="1">已支付</option>
            <option value="2">已取消</option>
            <option value="3">已退款</option>
          </select>
        </div>
        <div class="form-group filter-more">
          <select class="form-control" name="order_status">
            <option value="-1">全部履约状态</option>
            <option value="0">待支付</option>
            <option value="1">待发货</option>
            <option value="2">已发货</option>
            <option value="3">已签收</option>
            <option value="4">已完成</option>
            <option value="5">已取消</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">搜索</button>
        <button type="button" class="btn btn-default list-filter-toggle" data-filter-toggle aria-expanded="false"><i class="fa fa-filter"></i> 筛选<span class="list-filter-count" hidden></span></button>
        <button type="button" class="btn btn-default" onclick="resetOrders()">重置</button>
        <a href="./shop_config.php" class="btn btn-default">商城配置</a>
        <a href="./shop_goods.php" class="btn btn-default">商品管理</a>
      </form>
    </div>
    <div id="shop-order-error" class="alert alert-danger" role="alert" hidden>
      <span id="shop-order-error-message"></span>
      <button type="button" class="btn btn-default btn-sm" onclick="retryOrders()">重试</button>
    </div>
    <table id="ordersTable"></table>
  </div>
</div>

<div class="modal" id="order-modal" role="dialog" tabindex="-1" aria-labelledby="order-modal-title" data-backdrop="static">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="关闭">&times;</button>
        <h4 class="modal-title" id="order-modal-title">商城订单详情</h4>
      </div>
      <div class="modal-body">
        <div id="order-detail"></div>
        <hr>
        <form class="form-horizontal" id="logistics-form">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8');?>">
          <input type="hidden" name="id" id="order-id">
          <div class="form-group">
            <label class="col-sm-2 control-label">物流公司</label>
            <div class="col-sm-10"><input type="text" class="form-control" name="logistics_company" id="logistics-company"></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">物流单号</label>
            <div class="col-sm-10"><input type="text" class="form-control" name="tracking_no" id="tracking-no"></div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">履约状态</label>
            <div class="col-sm-10">
              <select class="form-control" name="order_status" id="order-status">
                <option value="1">待发货</option>
                <option value="2">已发货</option>
                <option value="3">已签收</option>
                <option value="4">已完成</option>
                <option value="5">已取消</option>
              </select>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
        <button type="button" class="btn btn-primary" onclick="saveLogistics()">保存物流</button>
      </div>
    </div>
  </div>
</div>

<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.min.js"></script>
<script src="../assets/js/bootstrap-table.min.js?v=2"></script>
<script src="../assets/js/bootstrap-table-page-jump-to.min.js?v=2"></script>
<script src="../assets/js/list-read-ui.js?v=4"></script>
<script>
var shopCsrfToken = <?php echo json_encode($csrf_token);?>;
function escapeHtml(str){
  return String(str == null ? '' : str).replace(/[&<>"']/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s];});
}
function payText(v){ return {0:'未支付',1:'已支付',2:'已取消',3:'已退款'}[parseInt(v,10)] || '未知'; }
function orderText(v){ return {0:'待支付',1:'待发货',2:'已发货',3:'已签收',4:'已完成',5:'已取消'}[parseInt(v,10)] || '未知'; }
function queryParams(params){
  $('#shop-order-error').prop('hidden', true);
  var form = $('#toolbar form').serializeArray();
  $.each(form, function(_, item){ params[item.name] = item.value; });
  var url = new URL(window.location.href);
  $.each(form, function(_, item){ if(item.value !== '') url.searchParams.set(item.name,item.value); else url.searchParams.delete(item.name); });
  url.searchParams.set('pageNumber',Math.floor(params.offset/params.limit)+1);
  url.searchParams.set('pageSize',params.limit);
  history.replaceState({},'',url.toString());
  return params;
}
$(function(){
  var initial = new URL(window.location.href).searchParams;
  $('#toolbar form :input[name]').each(function(){ if(initial.has(this.name)) $(this).val(initial.get(this.name)); });
  if(initial.has('keyword') && !initial.has('search_field')) $('#shop-search-field').val('all');
  $('#shop-search-field').on('change', function(){
    var hints = {pay_trade_no:'输入完整支付单号',shop_trade_no:'输入完整商城单号',merchant_uid:'输入商户 UID',goods_name:'输入商品名称关键词',buyer_contact:'输入完整联系方式',all:'订单号/商户UID/商品/联系'};
    $('#shop-search-keyword').attr('placeholder',hints[this.value] || hints.all);
  }).trigger('change');
  $('#ordersTable').on('listread:refresh', function(){ loadSummary(true); });
  loadSummary();
  $('#ordersTable').bootstrapTable({
    url: 'ajax_shop.php?act=orderList',
    ajax: window.ListReadUI ? ListReadUI.ajax('#ordersTable') : undefined, // list-read-ui.js 没加载到时列表照常显示
    method: 'post',
    contentType: 'application/x-www-form-urlencoded',
    ajaxOptions: {timeout:15000},
    responseHandler: function(data){
      if(!data || data.code != null && data.code !== 0 || !Array.isArray(data.rows)){
        showOrderError('商城订单查询失败，请重试。');
        return {total:0,rows:[]};
      }
      return data;
    },
    onLoadError: function(status){
      showOrderError(status === 0 ? '商城订单加载超时或网络中断，请重试。' : '商城订单服务暂时不可用，请重试。');
    },
    toolbar: '#toolbar',
    sidePagination: 'server',
    pagination: true,
    pageNumber: Math.max(1,parseInt(initial.get('pageNumber'),10)||1),
    pageSize: Math.max(1,Math.min(100,parseInt(initial.get('pageSize'),10)||20)),
    queryParamsType: 'limit',
    queryParams: queryParams,
    classes: 'table table-striped table-hover table-bordered',
    // 与其他列表页（assets/js/custom.js）一致：手机上每条记录显示为卡片，可切回表格；提示文字用中文
    cardView: window.matchMedia('(max-width: 767px)').matches,
    showToggle: window.matchMedia('(max-width: 767px)').matches,
    iconsPrefix: 'fa',
    icons: {toggleOff: 'fa-toggle-off', toggleOn: 'fa-toggle-on'},
    formatShowingRows: function(from,to,total){return '显示第 '+from+' 到第 '+to+' 条, 总共 <b>'+total+'</b> 条';},
    formatRecordsPerPage: function(n){return '每页显示 '+n+' 条';},
    formatNoMatches: function(){return '没有找到匹配的记录';},
    columns: [
      {field:'shop_trade_no', title:'商城订单号<br>支付订单号', formatter:function(value,row){return '<a href="javascript:openOrder('+row.id+')">'+escapeHtml(value)+'</a><br>'+escapeHtml(row.pay_trade_no);}},
      {field:'merchant_uid', title:'原商户UID', formatter:function(value){return escapeHtml(value || '');}},
      {field:'record_source_text', title:'记录模式', formatter:function(value){return escapeHtml(value || '');}},
      {field:'goods_name', title:'商品<br>金额', formatter:function(value,row){return escapeHtml(value)+' × '+escapeHtml(row.quantity)+'<br>￥<b>'+escapeHtml(row.money)+'</b>';}},
      {field:'buyer_name', title:'购买人<br>联系方式', formatter:function(value,row){return escapeHtml(value)+'<br>'+escapeHtml(row.buyer_contact);}},
      {field:'pay_status', title:'支付状态', formatter:function(value){var cls=parseInt(value,10)===1?'success':'default'; return '<span class="label label-'+cls+'">'+payText(value)+'</span>';}},
      {field:'order_status', title:'履约状态', formatter:function(value){return '<span class="label label-info">'+orderText(value)+'</span>';}},
      {field:'logistics_company', title:'物流', formatter:function(value,row){return escapeHtml(value || '')+'<br>'+escapeHtml(row.tracking_no || '');}},
      {field:'addtime', title:'创建时间<br>支付时间', formatter:function(value,row){return escapeHtml(value)+'<br>'+(row.paytime ? escapeHtml(row.paytime) : '');}},
      {field:'id', title:'操作', formatter:function(value){return '<button class="btn btn-xs btn-info" onclick="openOrder('+value+')">详情/物流</button> <button class="btn btn-xs btn-danger" onclick="deleteOrder('+value+')">删除</button>';}}
    ]
  });
});
var shopSummaryRequest = null;
function loadSummary(fresh){
  if(shopSummaryRequest) shopSummaryRequest.abort();
  shopSummaryRequest = $.ajax({url:'ajax_shop.php?act=summary',data:fresh === true ? {fresh:1} : {},dataType:'json',timeout:15000}).done(function(data){
    if(data.code !== 0){ $('#shop-summary').text('商城订单概况加载失败'); return; }
    var d = data.data;
    $('#shop-summary').html('全部商城订单：<b>'+escapeHtml(d.total_count)+'</b>，已支付订单：<b>'+escapeHtml(d.paid_count)+'</b>，订单总金额：￥<b>'+escapeHtml(d.total_money)+'</b>，已支付金额：￥<b>'+escapeHtml(d.paid_money)+'</b><br><small>'+escapeHtml(ListReadUI.summaryText(data.meta))+'</small>');
  }).fail(function(xhr,status){ if(status !== 'abort') $('#shop-summary').text('商城订单概况加载失败，请点击列表刷新重试。'); });
}
function searchOrders(){ $('#ordersTable').bootstrapTable('refresh', {pageNumber:1}); return false; }
function showOrderError(message){
  $('#shop-order-error-message').text(message);
  $('#shop-order-error').prop('hidden', false);
  $('#ordersTable').bootstrapTable('hideLoading');
}
function retryOrders(){ ListReadUI.refresh('#ordersTable'); }
function resetOrders(){ $('#toolbar form')[0].reset(); $('#shop-search-field').trigger('change'); searchOrders(); }
function openOrder(id){
  $.getJSON('ajax_shop.php?act=getOrder&id='+id, function(data){
    if(data.code !== 0){ layer.alert(data.msg,{icon:2}); return; }
    var r = data.data;
    $('#order-id').val(r.id);
    $('#logistics-company').val(r.logistics_company || '');
    $('#tracking-no').val(r.tracking_no || '');
    $('#order-status').val(r.order_status);
    var html = '<table class="table table-bordered">'+
      '<tr><th>商城订单号</th><td>'+escapeHtml(r.shop_trade_no)+'</td><th>支付订单号</th><td>'+escapeHtml(r.pay_trade_no)+'</td></tr>'+
      '<tr><th>原商户UID</th><td colspan="3">'+escapeHtml(r.merchant_uid || '')+'</td></tr>'+
      '<tr><th>原订单参数</th><td colspan="3">'+escapeHtml(r.merchant_param || '')+'</td></tr>'+
      '<tr><th>商品</th><td>'+escapeHtml(r.goods_name)+' × '+escapeHtml(r.quantity)+'</td><th>金额</th><td>￥'+escapeHtml(r.money)+'</td></tr>'+
      '<tr><th>购买人</th><td>'+escapeHtml(r.buyer_name)+'</td><th>联系方式</th><td>'+escapeHtml(r.buyer_contact)+'</td></tr>'+
      '<tr><th>支付状态</th><td>'+escapeHtml(r.pay_status_text)+'</td><th>履约状态</th><td>'+escapeHtml(r.order_status_text)+'</td></tr>'+
      '<tr><th>备注</th><td colspan="3">'+escapeHtml(r.buyer_remark || '')+'</td></tr>'+
      '</table>';
    $('#order-detail').html(html);
    $('#order-modal').modal('show');
  });
}
function saveLogistics(){
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({type:'POST', url:'ajax_shop.php?act=saveLogistics', data:$('#logistics-form').serialize(), dataType:'json',
    success:function(data){ layer.close(ii); if(data.code===0){ $('#order-modal').modal('hide'); ListReadUI.refresh('#ordersTable'); layer.msg(data.msg,{icon:1}); }else{ layer.alert(data.msg,{icon:2}); } },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function deleteOrder(id){
  layer.confirm('确认删除该商城订单记录？', {icon:0}, function(index){
    layer.close(index);
    $.post('ajax_shop.php?act=deleteOrder', {id:id,csrf_token:shopCsrfToken}, function(data){
      if(data.code===0){ ListReadUI.refresh('#ordersTable'); }else{ layer.alert(data.msg,{icon:2}); }
    }, 'json');
  });
}
</script>
