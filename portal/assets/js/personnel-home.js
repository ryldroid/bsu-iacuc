// ===== Personnel dashboard =====
const STATUS_API = ROOT_URL + "/apply/status";
const VERIFY_PAYMENT_API = ROOT_URL + "/apply/verify_payment";
const UNDO_PAYMENT_API = ROOT_URL + "/apply/undo_payment";
const HARD_COPY_API = ROOT_URL + "/apply/hard_copy";
const REJECT_PAYMENT_API = ROOT_URL + "/apply/reject_payment";
const RESTORE_API = ROOT_URL + "/apply/restore";
const CLEARANCE_VIEW_URL = ROOT_URL + "/apply/clearance/";

// ===== DOM refs =====
const protocolsList = document.getElementById("protocolsList");
const noResultsMsg = document.getElementById("noResultsMsg");
const noResultsText = document.getElementById("noResultsText");
const archiveFilter = document.getElementById("archiveFilter");
const archiveColumns = document.getElementById("archiveColumns");
const archiveTrigger = document.getElementById("archiveCategoryTrigger");
const archivePanel = document.getElementById("archiveCategoryOptions");
const archiveTriggerLabel = document.getElementById("archiveCategoryLabel");
const rowsPerPageSel = document.getElementById("rowsPerPageSelect");
const bulkActionsBar = document.getElementById("bulkActionsBar");
const paymentFilterWrapper = document.getElementById("paymentFilterWrapper");
const paymentFilterSelect = document.getElementById("paymentFilterSelect");
const clearancePanel = document.getElementById("clearancePanel");
const toggleSelectBtn = document.getElementById("toggleSelectBtn");
const toggleSelectBtnLabel = document.getElementById("toggleSelectBtnLabel");
const toggleSelectBtnIcon = document.getElementById("toggleSelectBtnIcon");
const VISIBLE_SELECTABLE =
  ".protocol:not(.protocol-row-hidden) .protocol-select-checkbox:not(:disabled)";
const bulkSelectControls = document.getElementById("bulkSelectControls");
const bulkSelectCount = document.getElementById("bulkSelectCount");
const selectAllBtn = document.getElementById("selectAllBtn");
const bulkDownloadBtn = document.getElementById("bulkDownloadBtn");
const bulkEndorseBtn = document.getElementById("bulkEndorseBtn");
const sortSelect = document.getElementById("inboxSortSelect");
const paymentClearBtn = document.getElementById("paymentClearBtn");
const statusFilters = document.getElementById("statusFilters");

const allRows = protocolsList
  ? [...protocolsList.querySelectorAll(".protocol")]
  : [];

const ALL_ARCHIVE = "all";
const DEFAULT_ROWS = 10;

let archiveCategory = ALL_ARCHIVE;
const startParams = new URLSearchParams(window.location.search);
const requestedStatus =
  startParams.get("archive") === "1"
    ? "archived"
    : (startParams.get("status") ?? VIEW_PREFERENCES.inboxStatus ?? "");
let statusFilter = statusFilters?.querySelector(
  `[data-status="${CSS.escape(requestedStatus)}"]`,
)
  ? requestedStatus
  : "";
const pager = createPagination({
  info: document.getElementById("paginationInfo"),
  buttons: document.getElementById("paginationButtons"),
  rowsSelect: rowsPerPageSel,
  defaultRows: DEFAULT_ROWS,
  noun: "protocols",
  onChange: () => renderTable(),
});

// ===== Search =====
const inboxSearch = createInboxSearch({
  onChange: () => {
    pager.page = 1;
    renderTable();
  },
});

// ===== Sort by =====
const SORT_PREFERENCE = "inboxSort";

function setUrlParam(params, key, value) {
  if (value) params.set(key, value);
  else params.delete(key);
}

function saveView() {
  const url = new URL(window.location);
  setUrlParam(url.searchParams, "q", inboxSearch.text);
  setUrlParam(
    url.searchParams,
    "rows",
    pager.rows !== DEFAULT_ROWS ? pager.rows : "",
  );
  setUrlParam(url.searchParams, "archive", "");
  setUrlParam(url.searchParams, "status", statusFilter);
  setUrlParam(url.searchParams, "payment", paymentFilterSelect?.value);
  setUrlParam(
    url.searchParams,
    "category",
    statusFilter === "archived" && archiveCategory !== ALL_ARCHIVE
      ? archiveCategory
      : "",
  );
  setUrlParam(url.searchParams, "page", pager.page > 1 ? pager.page : "");
  history.replaceState(null, "", url);
}

function applySort(mode) {
  allRows.sort(protocolSortComparator(mode));
  allRows.forEach((row) => protocolsList.appendChild(row));
}

sortSelect?.addEventListener("change", () => {
  saveViewPreference(SORT_PREFERENCE, sortSelect.value);
  syncProtocolSortControls(sortSelect);
  applySort(sortSelect.value);
  pager.page = 1;
  renderTable();
});

// ===== Show the payment filter and select button only on the Reviewed tab, and
// the clearance panel only on the Endorsed tab =====
function updateBulkActionsBarVisibility() {
  const canSelect =
    statusFilter === "reviewed" && REVIEWED_DOWNLOADABLE_COUNT > 0;

  if (paymentFilterWrapper) {
    paymentFilterWrapper.hidden = !canSelect;
    if (!canSelect) paymentFilterSelect.value = "";
  }
  if (clearancePanel) {
    clearancePanel.hidden = statusFilter !== "endorsed" || ENDORSED_COUNT === 0;
  }
  if (toggleSelectBtn) {
    toggleSelectBtn.hidden = !canSelect;
    if (toggleSelectBtn.hidden) {
      exitSelectionMode();
    }
  }
  if (bulkActionsBar) {
    bulkActionsBar.hidden =
      (paymentFilterWrapper?.hidden ?? true) &&
      (toggleSelectBtn?.hidden ?? true);
  }
}

// ===== Selection mode =====
function exitSelectionMode() {
  protocolsList?.classList.remove("selection-mode");
  if (toggleSelectBtnLabel) toggleSelectBtnLabel.textContent = "Select";
  if (toggleSelectBtnIcon) toggleSelectBtnIcon.hidden = false;
  if (bulkSelectControls) bulkSelectControls.hidden = true;
  protocolsList
    ?.querySelectorAll(".protocol-select-checkbox")
    .forEach((cb) => (cb.checked = false));
  updateBulkSelectUI();
}

function updateBulkSelectUI() {
  const checkboxes = [
    ...(protocolsList?.querySelectorAll(VISIBLE_SELECTABLE) ?? []),
  ];
  const selected = checkboxes.filter((cb) => cb.checked);

  if (bulkSelectCount) {
    bulkSelectCount.textContent = `${selected.length} selected`;
  }
  if (bulkDownloadBtn) {
    bulkDownloadBtn.disabled = selected.length === 0;
  }
  if (bulkEndorseBtn) {
    bulkEndorseBtn.disabled = !selected.some((cb) =>
      cb.hasAttribute("data-can-endorse"),
    );
  }
  if (selectAllBtn) {
    selectAllBtn.textContent =
      checkboxes.length > 0 && selected.length === checkboxes.length
        ? "Deselect All"
        : "Select All";
  }
}

toggleSelectBtn?.addEventListener("click", () => {
  const active = protocolsList.classList.toggle("selection-mode");
  if (toggleSelectBtnLabel)
    toggleSelectBtnLabel.textContent = active ? "Cancel" : "Select";
  if (toggleSelectBtnIcon) toggleSelectBtnIcon.hidden = active;
  if (bulkSelectControls) bulkSelectControls.hidden = !active;
  if (!active) {
    protocolsList
      .querySelectorAll(".protocol-select-checkbox")
      .forEach((cb) => (cb.checked = false));
  }
  updateBulkSelectUI();
});

protocolsList?.addEventListener("change", (e) => {
  if (!e.target.classList.contains("protocol-select-checkbox")) return;
  updateBulkSelectUI();
});

protocolsList?.addEventListener("click", (e) => {
  if (!protocolsList.classList.contains("selection-mode")) return;
  if (e.target.closest("a, button, input, label, select")) return;
  const checkbox = e.target
    .closest(".protocol")
    ?.querySelector(".protocol-select-checkbox:not(:disabled)");
  if (!checkbox) return;
  checkbox.checked = !checkbox.checked;
  updateBulkSelectUI();
});

selectAllBtn?.addEventListener("click", () => {
  const checkboxes = [
    ...(protocolsList?.querySelectorAll(VISIBLE_SELECTABLE) ?? []),
  ];
  const allSelected =
    checkboxes.length > 0 && checkboxes.every((cb) => cb.checked);
  checkboxes.forEach((cb) => (cb.checked = !allSelected));
  updateBulkSelectUI();
});

// ===== Selected protocol ids =====
function selectedProtocolIds(selector) {
  return [...(protocolsList?.querySelectorAll(selector) ?? [])]
    .map((cb) => parseInt(cb.closest(".protocol").dataset.protocolId, 10))
    .filter(Boolean);
}

bulkDownloadBtn?.addEventListener("click", () => {
  const protocolIds = selectedProtocolIds(".protocol-select-checkbox:checked");
  if (protocolIds.length === 0) return;
  window.location.href =
    ROOT_URL + "/apply/download_selected?ids=" + protocolIds.join(",");
});

bulkEndorseBtn?.addEventListener("click", () => {
  const protocolIds = selectedProtocolIds(
    ".protocol:not(.protocol-row-hidden) .protocol-select-checkbox[data-can-endorse]:checked",
  );
  const skippedCount =
    selectedProtocolIds(
      ".protocol:not(.protocol-row-hidden) .protocol-select-checkbox:checked",
    ).length - protocolIds.length;

  if (protocolIds.length === 0) return;
  openEndorsementModal(protocolIds, skippedCount);
});

// ===== Archive categories (shown on the Archive tab) =====
function setArchiveCategory(category) {
  const chosen = archivePanel?.querySelector(
    `[data-category="${CSS.escape(category ?? "")}"]`,
  );
  if (!chosen) return;

  archiveCategory = category;
  archivePanel.querySelectorAll(".status-card").forEach((option) => {
    option.classList.toggle("active", option === chosen);
    option.setAttribute("aria-pressed", option === chosen);
  });
  archiveTriggerLabel.textContent = chosen.dataset.label;
}

function closeArchivePanel() {
  archivePanel?.classList.remove("active");
  archiveTrigger?.classList.remove("open");
  archiveTrigger?.setAttribute("aria-expanded", "false");
}

archiveTrigger?.addEventListener("click", (e) => {
  e.stopPropagation();
  const isOpen = archivePanel.classList.toggle("active");
  archiveTrigger.classList.toggle("open", isOpen);
  archiveTrigger.setAttribute("aria-expanded", isOpen);
  if (isOpen) {
    positionEdgeAwareDropdown(archivePanel.closest(".sort-wrapper"), archivePanel);
  }
});

archivePanel?.querySelectorAll(".status-card").forEach((option) => {
  option.addEventListener("click", () => {
    setArchiveCategory(option.dataset.category);
    closeArchivePanel();
    pager.page = 1;
    renderTable();
  });
});

document.addEventListener("click", (e) => {
  if (!archiveFilter?.contains(e.target)) closeArchivePanel();
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeArchivePanel();
});

setArchiveCategory(ALL_ARCHIVE);
setArchiveCategory(startParams.get("category"));

// ===== Status filter =====
function setStatusFilter(status) {
  statusFilter = status;
  saveViewPreference("inboxStatus", status === "archived" ? "" : status);
  statusFilters.querySelectorAll(".status-card").forEach((tab) => {
    const active = tab.dataset.status === status;
    tab.classList.toggle("active", active);
    tab.setAttribute("aria-pressed", active);
  });
  pager.page = 1;
  updateBulkActionsBarVisibility();
  renderTable();
}

statusFilters?.addEventListener("click", (e) => {
  const tab = e.target.closest(".status-card");
  if (tab) setStatusFilter(tab.dataset.status);
});

if (statusFilters) {
  statusFilters.querySelectorAll(".status-card").forEach((tab) => {
    const active = tab.dataset.status === statusFilter;
    tab.classList.toggle("active", active);
    tab.setAttribute("aria-pressed", active);
  });
}

// ===== Payment status filter =====
paymentFilterSelect?.addEventListener("change", () => {
  pager.page = 1;
  renderTable();
});

paymentClearBtn?.addEventListener("click", () => {
  paymentFilterSelect.value = "";
  paymentFilterSelect.dispatchEvent(new Event("change"));
  paymentFilterSelect.focus({ preventScroll: true });
});

updateBulkActionsBarVisibility();

// ===== Main render =====
function renderTable() {
  if (archiveFilter) archiveFilter.hidden = statusFilter !== "archived";

  const visibleRows = allRows.filter((row) => {
    const slug = row.dataset.filterSlug;
    const title =
      row.querySelector(".research-title")?.textContent.toLowerCase() ?? "";
    const researcher = row.dataset.researcher ?? "";

    const matchesFilter = statusFilter
      ? slug === statusFilter &&
        (statusFilter !== "archived" ||
          archiveCategory === ALL_ARCHIVE ||
          row.dataset.archiveCategory === archiveCategory)
      : slug !== "archived";

    const matchesSearch =
      !inboxSearch.query ||
      title.includes(inboxSearch.query) ||
      researcher.includes(inboxSearch.query);

    const matchesPayment =
      !paymentFilterSelect?.value ||
      (slug === "reviewed" &&
        row.dataset.payment === paymentFilterSelect.value);

    return matchesFilter && matchesSearch && matchesPayment;
  });

  allRows.forEach((row) => row.classList.add("protocol-row-hidden"));

  const totalRows = visibleRows.length;
  if (archiveColumns) archiveColumns.hidden = statusFilter !== "archived" || totalRows === 0;
  const pageRows = pager.paginate(visibleRows);
  saveView();
  if (paymentClearBtn) paymentClearBtn.hidden = !paymentFilterSelect.value;

  pageRows.forEach((row) => row.classList.remove("protocol-row-hidden"));

  allRows
    .filter((row) => row.classList.contains("protocol-row-hidden"))
    .forEach((row) =>
      row
        .querySelectorAll(".protocol-select-checkbox")
        .forEach((cb) => (cb.checked = false)),
    );
  updateBulkSelectUI();

  if (noResultsMsg) {
    noResultsMsg.style.display = totalRows === 0 ? "flex" : "none";
    noResultsText.textContent =
      statusFilter === "archived" && !inboxSearch.query
        ? "No archived protocols."
        : "No protocols match your search.";
  }
}

// ===== Restore saved sort =====
restoreProtocolSort(sortSelect, SORT_PREFERENCE, applySort);

// ===== Restore search, rows per page, payment filter and page from the URL =====
(function restoreView() {
  const urlParams = new URLSearchParams(window.location.search);
  const rowsValue = urlParams.get("rows");
  const searchText = urlParams.get("q") ?? "";
  const paymentValue = urlParams.get("payment") ?? "";

  if (searchText) inboxSearch.setText(searchText);

  pager.setRows(rowsValue);

  if (
    paymentFilterSelect &&
    !paymentFilterWrapper.hidden &&
    [...paymentFilterSelect.options].some(
      (option) => option.value === paymentValue,
    )
  ) {
    paymentFilterSelect.value = paymentValue;
  }

  pager.page = Math.max(1, parseInt(urlParams.get("page"), 10) || 1);
})();

// ===== Initial render =====
renderTable();
