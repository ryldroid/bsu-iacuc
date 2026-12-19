// ===== Inbox search: the inline search box and the typed query =====
// Used by the personnel inbox and the researcher dashboard. onChange() redraws the list.
window.createInboxSearch = function ({ onChange }) {
  const input = document.getElementById("inboxSearchInput");
  const clearBtn = document.getElementById("inboxSearchClear");

  const search = {
    query: "",

    get text() {
      return input?.value.trim() ?? "";
    },

    setText(value) {
      if (!input) return;
      if (input.value !== value) input.value = value;
      search.query = value.trim().toLowerCase();
      clearBtn?.classList.toggle("visible", search.query.length > 0);
    },
  };

  input?.addEventListener("input", () => {
    search.setText(input.value);
    onChange();
  });
  clearBtn?.addEventListener("click", () => {
    search.setText("");
    onChange();
    input.focus();
  });

  return search;
};
