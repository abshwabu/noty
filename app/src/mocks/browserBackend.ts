import { mockIPC } from '@tauri-apps/api/mocks';
import type { FileNode, TrashItem, RecentVault, VaultInfo } from '../types/vault';

export function setupBrowserMockBackend() {
  if (typeof window === 'undefined' || (window as any).__TAURI_INTERNALS__) {
    return;
  }

  console.info('[Noty] Browser development mode detected: initializing mock vault backend');

  let currentVault: VaultInfo = {
    name: 'Obsidian Notes',
    path: '/home/user/Documents/Obsidian Notes',
    has_obsidian: true,
    obsidian_hints: {
      attachment_folder: 'attachments',
      new_file_location: 'notes',
      theme: 'dark',
    },
  };

  const recentVaults: RecentVault[] = [
    {
      name: 'Obsidian Notes',
      path: '/home/user/Documents/Obsidian Notes',
      last_opened: Math.floor(Date.now() / 1000) - 120,
    },
    {
      name: 'Work Vault',
      path: '/home/user/Documents/Work Vault',
      last_opened: Math.floor(Date.now() / 1000) - 86400 * 2,
    },
  ];

  let filesMap = new Map<string, string>([
    [
      'Welcome.md',
      `---
title: Welcome to Noty
tags: [obsidian, tauri, markdown, editor]
created: 2026-11-21
rating: 5
published: true
---

# Welcome to Noty 🚀

Noty is an offline-first Obsidian-compatible markdown notes app built with **Tauri 2 + Vue 3** and **CodeMirror 6**.

> [!tip] Three Editor Modes
> Toggle between **Live Preview**, **Source mode**, and **Reading view** using the mode switcher in the header or by pressing ==Ctrl+E==.

### Interactive Tasks
- [x] CodeMirror 6 editor engine
- [x] Live Preview mode (markdown syntax hidden when cursor outside)
- [x] Frontmatter YAML properties editor
- [ ] Try creating your first note with Ctrl+N

### Math Formulas (KaTeX)
Here is an inline formula: $E = mc^2$ and Euler's identity: $e^{i\\pi} + 1 = 0$.

Display math block:
$$
\\int_{-\\infty}^{\\infty} e^{-x^2} dx = \\sqrt{\\pi}
$$

### Flowchart (Mermaid)
\`\`\`mermaid
flowchart LR
    A[Vault Folder] --> B[Rust Core]
    B --> C[Tauri 2 IPC]
    C --> D[CodeMirror 6]
    D --> E[Live Preview]
\`\`\`

### Formatted Table
| Feature | Supported | Notes |
| ------- | --------- | ----- |
| Live Preview | Yes | Obsidian-grade |
| Frontmatter UI | Yes | YAML sync |
| Vim Mode | Yes | Modal editing |
| KaTeX Math | Yes | Inline & Block |

### Formatting Demo
- **Bold text**, *italic text*, ~~strikethrough~~, ==highlighted text==, and \`inline code\`.
- Footnote reference[^1] demo.
%% Hidden internal comment %%

---
[^1]: Noty is designed to run smoothly on desktop and mobile.
`,
    ],
    [
      'Obsidian Import.md',
      '# Obsidian Vault Import\n\nExisting Obsidian vaults work natively without file conversions.\n\n- Detected attachment folder: `attachments`\n- Detected theme: `dark`\n',
    ],
    [
      'Projects/Noty.md',
      '# Noty Architecture\n\n- Rust backend with `notify` filesystem watcher\n- Pinia store managing file tree and workspace configuration\n- CodeMirror 6 markdown editor\n',
    ],
    [
      'Projects/Tauri 2.md',
      '# Tauri 2 Features\n\n- Multiplatform support (Linux + Android)\n- Secure IPC and permissions\n- Minimal binary size footprint\n',
    ],
  ]);

  let trashItems: TrashItem[] = [
    {
      id: 'trash_1',
      original_relative_path: 'Old Draft.md',
      trash_filename: '1732178000_Old Draft.md',
      deleted_at: Math.floor(Date.now() / 1000) - 3600,
      is_dir: false,
      size: 142,
    },
  ];

  let workspaceConfig: any = {
    collapsed_folders: [],
    active_file: 'Welcome.md',
    sort_by: 'name-asc',
  };

  const vaultStates = new Map<string, { files: Map<string, string>; workspaceConfig: any }>([
    [
      currentVault.path,
      {
        files: filesMap,
        workspaceConfig,
      },
    ],
  ]);

  function switchMockVaultState(vaultPath: string, createFresh: boolean) {
    if (createFresh || !vaultStates.has(vaultPath)) {
      const freshState = {
        files: new Map<string, string>(),
        workspaceConfig: {
          collapsed_folders: [],
          active_file: null,
          sort_by: 'name-asc',
        },
      };
      vaultStates.set(vaultPath, freshState);
    }
    const state = vaultStates.get(vaultPath)!;
    filesMap = state.files;
    workspaceConfig = state.workspaceConfig;
  }

  let mockLastSyncedAt = Math.floor(Date.now() / 1000) - 300;

  mockIPC((cmd, args: any) => {
    switch (cmd) {
      case 'vault_get_current':
        return currentVault;

      case 'vault_get_recents':
        return recentVaults;

      case 'vault_remove_recent': {
        const idx = recentVaults.findIndex((v) => v.path === args.path);
        if (idx !== -1) recentVaults.splice(idx, 1);
        return null;
      }

      case 'vault_pick_folder':
        return '/home/user/Documents/My New Vault';

      case 'vault_open': {
        const path = args.path || '/home/user/Documents/Default Vault';
        const name = path.split('/').pop() || 'Vault';
        switchMockVaultState(path, false);
        currentVault = {
          name,
          path,
          has_obsidian: path.includes('Obsidian'),
          obsidian_hints: path.includes('Obsidian')
            ? { attachment_folder: 'attachments', theme: 'dark' }
            : undefined,
        };
        return currentVault;
      }

      case 'vault_create': {
        const name = args.name;
        const path = `/home/user/Documents/${name}`;
        switchMockVaultState(path, true);
        currentVault = {
          name,
          path,
          has_obsidian: false,
        };
        recentVaults.unshift({
          name,
          path: currentVault.path,
          last_opened: Math.floor(Date.now() / 1000),
        });
        return currentVault;
      }

      case 'vault_list_tree': {
        const rootNodes: FileNode[] = [];
        const dirMap = new Map<string, FileNode>();

        // Build directories
        for (const filePath of filesMap.keys()) {
          const parts = filePath.split('/');
          let currentPath = '';

          for (let i = 0; i < parts.length - 1; i++) {
            const folderName = parts[i];
            const prevPath = currentPath;
            currentPath = currentPath ? `${currentPath}/${folderName}` : folderName;

            if (!dirMap.has(currentPath)) {
              const folderNode: FileNode = {
                id: currentPath,
                name: folderName,
                path: `${currentVault.path}/${currentPath}`,
                relative_path: currentPath,
                is_dir: true,
                size: 0,
                modified_at: Date.now() / 1000,
                children: [],
              };
              dirMap.set(currentPath, folderNode);

              if (prevPath && dirMap.has(prevPath)) {
                dirMap.get(prevPath)!.children!.push(folderNode);
              } else if (!prevPath) {
                rootNodes.push(folderNode);
              }
            }
          }

          // File node
          const fileName = parts[parts.length - 1];
          const fileNode: FileNode = {
            id: filePath,
            name: fileName,
            path: `${currentVault.path}/${filePath}`,
            relative_path: filePath,
            is_dir: false,
            extension: fileName.split('.').pop(),
            size: (filesMap.get(filePath) || '').length,
            modified_at: Date.now() / 1000,
          };

          if (parts.length > 1) {
            const parentPath = parts.slice(0, -1).join('/');
            dirMap.get(parentPath)?.children?.push(fileNode);
          } else {
            rootNodes.push(fileNode);
          }
        }

        return rootNodes;
      }

      case 'vault_read_file': {
        const content = filesMap.get(args.relativePath);
        if (content !== undefined) return content;
        return '# Untitled Note\n';
      }

      case 'vault_write_file': {
        filesMap.set(args.relativePath, args.content);
        return true;
      }

      case 'vault_write_binary': {
        const ext = String(args.relativePath || '').split('.').pop()?.toLowerCase() || '';
        const textExts = new Set(['md', 'markdown', 'txt', 'json', 'css', 'canvas', 'base', 'yaml', 'yml', 'svg', 'csv', 'html', 'js', 'ts']);
        if (textExts.has(ext) && Array.isArray(args.dataBytes)) {
          filesMap.set(args.relativePath, new TextDecoder('utf-8').decode(new Uint8Array(args.dataBytes)));
        } else {
          filesMap.set(args.relativePath, `[binary file: ${args.dataBytes?.length || 0} bytes]`);
        }
        return true;
      }

      case 'vault_create_file': {
        filesMap.set(args.relativePath, args.content || '');
        return args.relativePath;
      }

      case 'vault_create_folder': {
        // Mock folder creation
        filesMap.set(`${args.relativePath}/.placeholder`, '');
        return args.relativePath;
      }

      case 'vault_rename': {
        const content = filesMap.get(args.oldRelativePath);
        if (content !== undefined) {
          filesMap.delete(args.oldRelativePath);
          filesMap.set(args.newRelativePath, content);
        }
        return true;
      }

      case 'vault_move': {
        const content = filesMap.get(args.sourceRelativePath);
        const fileName = args.sourceRelativePath.split('/').pop() || '';
        const newRel = args.targetFolderRelativePath
          ? `${args.targetFolderRelativePath}/${fileName}`
          : fileName;

        if (content !== undefined) {
          filesMap.delete(args.sourceRelativePath);
          filesMap.set(newRel, content);
        }
        return newRel;
      }

      case 'vault_delete': {
        const content = filesMap.get(args.relativePath) || '';
        filesMap.delete(args.relativePath);
        const trashItem: TrashItem = {
          id: `trash_${Date.now()}`,
          original_relative_path: args.relativePath,
          trash_filename: `${Date.now()}_${args.relativePath.split('/').pop()}`,
          deleted_at: Math.floor(Date.now() / 1000),
          is_dir: false,
          size: content.length,
        };
        trashItems.push(trashItem);
        return trashItem;
      }

      case 'vault_list_trash':
        return trashItems;

      case 'vault_restore_trash': {
        const idx = trashItems.findIndex((t) => t.id === args.itemId);
        if (idx !== -1) {
          const item = trashItems.splice(idx, 1)[0];
          filesMap.set(item.original_relative_path, '# Restored Note\n');
          return item.original_relative_path;
        }
        return 'restored.md';
      }

      case 'vault_empty_trash':
        trashItems = [];
        return true;

      case 'vault_read_config':
        return JSON.stringify(workspaceConfig);

      case 'vault_write_config':
        try {
          workspaceConfig = JSON.parse(args.content);
          const state = vaultStates.get(currentVault.path);
          if (state) state.workspaceConfig = workspaceConfig;
        } catch {}
        return true;

      case 'vault_list_snippets':
        return ['translucent-ui', 'custom-accents'];

      case 'vault_read_snippet':
        if (args.snippetName.includes('translucent')) {
          return '/* Translucent sidebar snippet */\n.workspace-ribbon, .sidebar-container { backdrop-filter: blur(8px); }';
        }
        return '/* Custom Accent Snippet */\n:root { --interactive-accent: #8b5cf6; }';

      case 'vault_write_snippet':
        return true;

      case 'vault_open_popout':
        if (typeof window !== 'undefined') {
          window.open(window.location.href, '_blank', 'width=800,height=600');
        }
        return true;

      case 'vault_get_backlinks': {
        const target = (args.relativePath || '').replace(/\.md$/, '').split('/').pop() || '';
        return {
          linked_mentions: [
            {
              source_path: 'Welcome.md',
              source_title: 'Welcome',
              line_number: 48,
              context_snippet: `Reference to [[${target}]] in this note.`,
              alias: null,
              heading: null,
            },
          ],
          unlinked_mentions: [
            {
              source_path: 'Obsidian Import.md',
              source_title: 'Obsidian Import',
              line_number: 12,
              match_text: target,
              context_snippet: `Discussion about ${target} without a direct wikilink.`,
            },
          ],
        };
      }

      case 'vault_get_outgoing_links': {
        return [
          {
            target_note: 'Obsidian Import',
            display_text: 'Obsidian Import',
            heading: null,
            block: null,
            is_embed: false,
            is_resolved: true,
            line_number: 14,
          },
          {
            target_note: 'Nonexistent Note',
            display_text: 'Nonexistent Note',
            heading: null,
            block: null,
            is_embed: false,
            is_resolved: false,
            line_number: 22,
          },
          {
            target_note: 'attachments/diagram.png',
            display_text: 'diagram.png',
            heading: null,
            block: null,
            is_embed: true,
            is_resolved: true,
            line_number: 30,
          },
        ];
      }

      case 'vault_get_tags': {
        return [
          { tag: 'obsidian', count: 5, files: ['Welcome.md', 'Obsidian Import.md'] },
          { tag: 'tauri', count: 4, files: ['Welcome.md', 'Projects/Noty.md'] },
          { tag: 'project/mobile', count: 3, files: ['Projects/Noty.md'] },
          { tag: 'markdown/editor', count: 2, files: ['Welcome.md'] },
          { tag: 'tasks', count: 2, files: ['Welcome.md'] },
        ];
      }

      case 'vault_get_outline': {
        const content = filesMap.get(args.relativePath) || '';
        const headings: any[] = [];
        const lines = content.split('\n');
        lines.forEach((line, idx) => {
          const m = line.match(/^(#{1,6})\s+(.*)$/);
          if (m) {
            headings.push({
              level: m[1].length,
              text: m[2].trim(),
              line_number: idx + 1,
            });
          }
        });
        if (headings.length === 0) {
          headings.push({ level: 1, text: 'Note Title', line_number: 1 });
        }
        return headings;
      }

      case 'vault_get_graph_data': {
        const nodes: any[] = [];
        const edges: any[] = [];
        Array.from(filesMap.keys()).forEach((path) => {
          if (path.endsWith('.md')) {
            const name = path.replace(/\.md$/, '').split('/').pop() || path;
            nodes.push({
              id: path,
              name,
              path,
              link_count: 2,
              tags: ['note'],
            });
          }
        });
        if (nodes.length >= 2) {
          edges.push({ source: nodes[0].id, target: nodes[1].id });
        }
        return { nodes, edges };
      }

      case 'vault_update_links_on_rename':
        return 1;

      case 'vault_search': {
        const q = (args.query || '').trim();
        const opts = args.options || {};
        const isCase = opts.case_sensitive || false;
        const isRegex = opts.regex || false;
        const isMoreContext = opts.more_context || false;

        const results: any[] = [];
        let totalMatches = 0;

        filesMap.forEach((content, filePath) => {
          if (!filePath.endsWith('.md')) return;
          const fileTitle = filePath.replace(/\.md$/, '').split('/').pop() || filePath;
          const lines = content.split('\n');
          const matches: any[] = [];

          let re: RegExp | null = null;
          if (isRegex) {
            try {
              re = new RegExp(q, isCase ? 'g' : 'gi');
            } catch {}
          }

          lines.forEach((line, idx) => {
            let found = false;
            let start = 0;
            let end = 0;

            if (re) {
              const m = re.exec(line);
              if (m) {
                found = true;
                start = m.index;
                end = start + m[0].length;
              }
            } else if (q.startsWith('tag:')) {
              const targetTag = q.slice(4).trim();
              if (line.toLowerCase().includes(targetTag.toLowerCase())) {
                found = true;
                start = line.toLowerCase().indexOf(targetTag.toLowerCase());
                end = start + targetTag.length;
              }
            } else if (q.startsWith('path:')) {
              const targetPath = q.slice(5).trim();
              if (filePath.toLowerCase().includes(targetPath.toLowerCase())) {
                found = true;
              }
            } else {
              const checkLine = isCase ? line : line.toLowerCase();
              const checkQ = isCase ? q : q.toLowerCase();
              const pos = checkLine.indexOf(checkQ);
              if (pos !== -1) {
                found = true;
                start = pos;
                end = pos + q.length;
              }
            }

            if (found) {
              const before_context = isMoreContext
                ? lines.slice(Math.max(0, idx - 2), idx)
                : [];
              const after_context = isMoreContext
                ? lines.slice(idx + 1, idx + 3)
                : [];

              matches.push({
                line_number: idx + 1,
                line_text: line,
                match_start: start,
                match_end: end,
                before_context,
                after_context,
              });
            }
          });

          if (matches.length > 0) {
            totalMatches += matches.length;
            results.push({
              file_path: filePath,
              file_title: fileTitle,
              modified_at: Math.floor(Date.now() / 1000),
              matches,
              total_matches: matches.length,
            });
          }
        });

        return {
          results,
          total_files: results.length,
          total_matches: totalMatches,
          duration_ms: 1.5,
        };
      }

      case 'vault_preview_global_replace': {
        const req = args.request;
        const previews: any[] = [];
        filesMap.forEach((content, path) => {
          if (!path.endsWith('.md')) return;
          const lines = content.split('\n');
          lines.forEach((line, idx) => {
            if (line.toLowerCase().includes(req.search_query.toLowerCase())) {
              previews.push({
                file_path: path,
                line_number: idx + 1,
                original_line: line,
                replaced_line: line.replace(new RegExp(req.search_query, 'gi'), req.replacement),
              });
            }
          });
        });
        return previews;
      }

      case 'vault_execute_global_replace': {
        const req = args.request;
        let modified = 0;
        let occurrences = 0;
        filesMap.forEach((content, path) => {
          if (!path.endsWith('.md')) return;
          if (lineContains(content, req.search_query)) {
            const updated = content.replace(new RegExp(req.search_query, 'gi'), req.replacement);
            filesMap.set(path, updated);
            modified++;
            occurrences++;
          }
        });
        function lineContains(text: string, q: string) {
          return text.toLowerCase().includes(q.toLowerCase());
        }
        return {
          files_modified: modified,
          occurrences_replaced: occurrences,
        };
      }

      case 'sync_get_config': {
        return {
          server_url: 'http://localhost:8080',
          token: 'mock_token_dev_123',
          device_id: 'dev_mock_001',
          device_name: 'Desktop Mock',
          vault_id: 'vlt_mock_work',
          vault_name: 'Work Notes',
          e2ee_passphrase: null,
          auto_sync_minutes: 0,
          auto_sync_on_open: false,
          excluded_patterns: [],
          last_synced_at: Math.floor(Date.now() / 1000) - 300,
          last_cursor: 12,
        };
      }

      case 'sync_save_config': {
        return null;
      }

      case 'vault_get_current': {
        return currentVault;
      }

      case 'sync_login': {
        return {
          token: 'mock_bearer_token_' + Date.now(),
          device: { id: 'dev_mock_' + Date.now(), name: args.deviceName || 'Browser Client' },
          user: { id: 'usr_mock_1', username: args.username },
        };
      }

      case 'sync_register': {
        return {
          token: 'mock_bearer_token_' + Date.now(),
          device: { id: 'dev_mock_' + Date.now(), name: args.deviceName || 'Browser Client' },
          user: { id: 'usr_mock_1', email: args.email, name: args.email },
        };
      }

      case 'sync_list_vaults': {
        return [
          { id: 'vlt_mock_work', name: 'Work Notes', version_retention_days: 30 },
          { id: 'vlt_mock_personal', name: 'Personal Vault', version_retention_days: 14 },
        ];
      }

      case 'sync_create_vault': {
        return {
          id: 'vlt_mock_' + Date.now(),
          name: args.name,
          version_retention_days: 30,
        };
      }

      case 'sync_now': {
        mockLastSyncedAt = Math.floor(Date.now() / 1000);
        return {
          pushed: 1,
          pulled: 0,
          merged: 0,
          conflicts: 0,
          deleted_local: 0,
          deleted_remote: 0,
          timestamp: mockLastSyncedAt,
          error: null,
        };
      }

      case 'sync_upload_vault':
      case 'sync_download_vault': {
        return {
          pushed: 5,
          pulled: 5,
          merged: 0,
          conflicts: 0,
          deleted_local: 0,
          deleted_remote: 0,
          timestamp: Math.floor(Date.now() / 1000),
          error: null,
        };
      }

      case 'sync_get_status': {
        return {
          is_syncing: false,
          last_synced_at: mockLastSyncedAt,
          configured: true,
          vault_name: 'Work Notes',
          unresolved_conflicts_count: 0,
        };
      }

      case 'sync_get_logs': {
        const now = Math.floor(Date.now() / 1000);
        return [
          { id: 1, timestamp: now - 300, level: 'info', message: 'Sync cycle completed successfully', details: 'Pushed: 1, Pulled: 0' },
          { id: 2, timestamp: now - 302, level: 'info', message: 'Starting sync cycle', details: 'Vault: Work Notes' },
        ];
      }

      case 'sync_get_conflicts': {
        return [];
      }

      case 'sync_resolve_conflict': {
        return null;
      }

      default:
        console.warn('[Mock IPC] Unhandled command:', cmd, args);
        return null;
    }
  }, { shouldMockEvents: true });
}
