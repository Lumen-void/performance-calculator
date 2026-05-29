<?php
$includeDrawer = $includeDrawer ?? false;
$includeMentions = $includeMentions ?? false;
?>
    </main>
  </div>

  <?php if ($includeDrawer): ?>
    <div class="drawer-overlay" id="drawerOverlay"></div>
    <aside class="drawer" id="taskDrawer">
      <div class="drawer-header">
        <div>
          <h3 id="drawerTitle">Task Details</h3>
          <p id="drawerMeta" class="drawer-meta"></p>
        </div>
        <button class="btn ghost drawer-close" type="button" id="drawerClose">Close</button>
      </div>
      <div class="drawer-badges" id="drawerBadges"></div>
      <div class="drawer-body" id="drawerContent"></div>
    </aside>
  <?php endif; ?>

  <?php if ($includeMentions): ?>
    <script type="application/json" id="mentionData"><?php echo $mentionJsonSafe; ?></script>
  <?php endif; ?>
  <script src="assets/app.js"></script>
</body>
</html>
