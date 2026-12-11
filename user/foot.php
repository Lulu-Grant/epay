<footer class="lp-footer">&copy; 2016-<?php echo date("Y")?> <a href="/" target="_blank" rel="noopener"><?php echo $conf['sitename']?></a></footer>
<script src="<?php echo $cdnpublic?>jquery/3.4.1/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script>
(function(){
  var body=document.body,toggles=document.querySelectorAll('[data-lp-aside]');
  function set(open){
    body.classList.toggle('lp-aside-open',open);
    for(var i=0;i<toggles.length;i++) if(toggles[i].hasAttribute('aria-expanded')) toggles[i].setAttribute('aria-expanded',open?'true':'false');
  }
  for(var i=0;i<toggles.length;i++) toggles[i].addEventListener('click',function(){set(!body.classList.contains('lp-aside-open'));});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&body.classList.contains('lp-aside-open'))set(false);});
})();
</script>
</body>
</html>
