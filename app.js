const records = {};
const emptyMessages = {
  alumni: "No alumni here yet. Be the first to join the directory.",
  updates: "No updates yet. Share what’s new with you.",
  messages: "No messages yet. Start the conversation.",
  jobs: "No opportunities yet. Share one with the community."
};

function element(tag, text, className) {
  const node = document.createElement(tag);
  node.textContent = text;
  if (className) node.className = className;
  return node;
}

function render(resource) {
  const list = document.getElementById(`${resource}-list`);
  const query = resource === "alumni" ? document.getElementById("search").value.trim().toLowerCase() : "";
  const items = (records[resource] || []).filter(item =>
    !query || [item.name, item.year, item.field, item.location].some(value => value.toLowerCase().includes(query))
  );
  list.replaceChildren();
  if (!items.length) {
    list.append(element("p", query ? "No alumni match your search." : emptyMessages[resource], "empty"));
    return;
  }
  for (const item of items) {
    const article = document.createElement("article");
    article.className = "entry";
    if (resource === "alumni") {
      article.append(element("div", item.name.charAt(0).toUpperCase(), "avatar"));
      const details = document.createElement("div");
      details.append(element("h4", item.name), element("p", `${item.field} · ${item.location}`), element("span", `CLASS OF ${item.year}`, "entry-meta"));
      article.append(details);
    } else if (resource === "jobs") {
      const details = document.createElement("div");
      details.append(element("h4", item.title), element("p", `${item.company} · ${item.location}`));
      const link = element("a", "View opportunity ↗", "entry-link");
      link.href = item.url;
      link.target = "_blank";
      link.rel = "noopener noreferrer";
      details.append(link);
      article.append(details);
    } else {
      const details = document.createElement("div");
      details.append(element("h4", item.author), element("p", item.content, "entry-content"), element("span", item.created_at.slice(0, 10), "entry-meta"));
      article.append(details);
    }
    list.append(article);
  }
}

async function load(resource) {
  const response = await fetch(`/api/${resource}`);
  if (!response.ok) throw new Error("Could not load content.");
  records[resource] = await response.json();
  render(resource);
}

for (const form of document.querySelectorAll("form[data-resource]")) {
  const resource = form.dataset.resource;
  load(resource).catch(() => {
    document.getElementById(`${resource}-list`).replaceChildren(element("p", "Could not load content. Please refresh the page.", "empty"));
  });
  form.addEventListener("submit", async event => {
    event.preventDefault();
    const status = form.querySelector(".form-status");
    const button = form.querySelector("button");
    status.textContent = "";
    button.disabled = true;
    try {
      const response = await fetch(`/api/${resource}`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(Object.fromEntries(new FormData(form)))
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.error || "Something went wrong.");
      form.reset();
      status.textContent = "Posted successfully.";
      try {
        await load(resource);
      } catch {
        status.textContent = "Posted successfully, but the list could not be refreshed. Please reload the page.";
      }
    } catch (error) {
      status.textContent = error.message || "Could not save. Please try again.";
    } finally {
      button.disabled = false;
    }
  });
}

document.getElementById("search").addEventListener("input", () => render("alumni"));
