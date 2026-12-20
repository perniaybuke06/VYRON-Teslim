using System;
using System.Drawing;
using System.Collections.Generic;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    internal sealed partial class DocumentsWorkspace
    {
        private readonly TreeView folderTree = new TreeView {
            Dock = DockStyle.Fill,
            HideSelection = false,
            BorderStyle = BorderStyle.None
        };

        private long activeFolder = -1;
        private bool loadingFolders;

        private void ConfigureFolderPanel(TableLayoutPanel layout)
        {
            layout.Controls.Remove(grid);

            var split = new SplitContainer {
                Dock = DockStyle.Fill,
                SplitterDistance = 200,
                BackColor = Color.White
            };

            var panel = new TableLayoutPanel {
                Dock = DockStyle.Fill,
                ColumnCount = 1,
                RowCount = 3
            };

            panel.RowStyles.Add(new RowStyle(SizeType.Absolute, 35));
            panel.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            panel.RowStyles.Add(new RowStyle(SizeType.Absolute, 115));

            panel.Controls.Add(new Label {
                Text = "KLASÖRLER",
                Dock = DockStyle.Fill,
                Font = new Font("Segoe UI", 11, FontStyle.Bold)
            }, 0, 0);

            panel.Controls.Add(folderTree, 0, 1);

            var buttons = new FlowLayoutPanel {
                Dock = DockStyle.Fill,
                AutoScroll = true
            };

            buttons.Controls.Add(DocumentButton(
                "+ Klasör", Color.SeaGreen, CreateFolder));

            buttons.Controls.Add(DocumentButton(
                "Ad değiştir", Color.SteelBlue, RenameFolder));

            buttons.Controls.Add(DocumentButton(
                "Klasörü sil", Color.Firebrick, DeleteFolder));

            buttons.Controls.Add(DocumentButton(
                "Belgeyi taşı", Color.SteelBlue, MoveDocument));

            panel.Controls.Add(buttons, 0, 2);

            split.Panel1.Controls.Add(panel);
            split.Panel2.Controls.Add(grid);
            layout.Controls.Add(split, 0, 2);

            folderTree.AfterSelect += async (s, e) => {
                if (loadingFolders) return;
                activeFolder = Convert.ToInt64(e.Node.Tag);
                await RefreshDocuments();
            };

            Shown += async (s, e) => {
                try { await LoadFolders(); }
                catch (Exception ex) { status.Text = ex.Message; }
            };
        }

        private async Task LoadFolders()
        {
            var result = await repo.SendAsync(
                HttpMethod.Get, "folders/manage.php");

            var rows = AuthorizationRepository.Rows(result, "folders");

            loadingFolders = true;
            folderTree.BeginUpdate();

            try {
                folderTree.Nodes.Clear();

                var all = new TreeNode("Tüm belgeler") { Tag = -1L };
                var root = new TreeNode("Ana klasör") { Tag = 0L };

                folderTree.Nodes.Add(all);
                folderTree.Nodes.Add(root);

                var nodes = new Dictionary<long, TreeNode>();
                nodes[0] = root;
                nodes[-1] = all;

                foreach (var row in rows) {
                    long id = Convert.ToInt64(
                        AuthorizationRepository.Value(row, "id"));

                    nodes[id] = new TreeNode(
                        AuthorizationRepository.Value(row, "name")) {
                            Tag = id
                        };
                }

                foreach (var row in rows) {
                    long id = Convert.ToInt64(
                        AuthorizationRepository.Value(row, "id"));

                    long parent;
                    long.TryParse(
                        AuthorizationRepository.Value(row, "parent_id"),
                        out parent);

                    if (nodes.ContainsKey(parent) && parent != id)
                        nodes[parent].Nodes.Add(nodes[id]);
                }

                root.ExpandAll();

                folderTree.SelectedNode =
                    nodes.ContainsKey(activeFolder)
                    ? nodes[activeFolder] : all;

                activeFolder = Convert.ToInt64(
                    folderTree.SelectedNode.Tag);
            }
            finally {
                folderTree.EndUpdate();
                loadingFolders = false;
            }
        }

        private string AskFolderName(string initial = "")
        {
            using (var dialog = new Form {
                Text = "Klasör adı",
                ClientSize = new Size(380, 125),
                StartPosition = FormStartPosition.CenterParent,
                FormBorderStyle = FormBorderStyle.FixedDialog
            }) {
                var input = new TextBox {
                    Text = initial,
                    Width = 340,
                    Location = new Point(20, 20),
                    MaxLength = 150
                };

                var save = new Button {
                    Text = "Kaydet",
                    DialogResult = DialogResult.OK,
                    Location = new Point(260, 65),
                    Width = 100
                };

                dialog.Controls.Add(input);
                dialog.Controls.Add(save);
                dialog.AcceptButton = save;

                return dialog.ShowDialog(this) == DialogResult.OK
                    ? input.Text.Trim() : null;
            }
        }

        private async Task CreateFolder()
        {
            string name = AskFolderName();

            if (string.IsNullOrWhiteSpace(name)) return;

            await repo.SendAsync(HttpMethod.Post,
                "folders/manage.php", new {
                    action = "create",
                    name = name,
                    parent_id = Math.Max(0L, activeFolder)
                });

            await LoadFolders();
        }

        private async Task RenameFolder()
        {
            if (activeFolder <= 0)
                throw new InvalidOperationException("Bir klasör seçin.");

            string name = AskFolderName(folderTree.SelectedNode.Text);

            if (string.IsNullOrWhiteSpace(name)) return;

            await repo.SendAsync(HttpMethod.Post,
                "folders/manage.php", new {
                    action = "rename",
                    id = activeFolder,
                    name = name
                });

            await LoadFolders();
        }

        private async Task DeleteFolder()
        {
            if (activeFolder <= 0)
                throw new InvalidOperationException("Bir klasör seçin.");

            if (MessageBox.Show(this,
                "Seçilen klasör silinsin mi?",
                "Onay", MessageBoxButtons.YesNo,
                MessageBoxIcon.Warning,
                MessageBoxDefaultButton.Button2)
                != DialogResult.Yes) return;

            await repo.SendAsync(HttpMethod.Post,
                "folders/manage.php", new {
                    action = "delete",
                    id = activeFolder
                });

            activeFolder = -1;
            await LoadFolders();
            await RefreshDocuments();
        }

        private async Task MoveDocument()
        {
            long id = SelectedDocumentId();

            var result = await repo.SendAsync(
                HttpMethod.Get, "folders/manage.php");

            var rows = AuthorizationRepository.Rows(result, "folders");

            using (var dialog = new Form {
                Text = "Hedef klasörü seç",
                ClientSize = new Size(420, 350),
                StartPosition = FormStartPosition.CenterParent
            }) {
                var list = new ListBox { Dock = DockStyle.Fill };
                var ids = new List<long>();

                list.Items.Add("Ana klasör");
                ids.Add(0);

                foreach (var row in rows) {
                    long folderId = Convert.ToInt64(
                        AuthorizationRepository.Value(row, "id"));

                    list.Items.Add(
                        AuthorizationRepository.Value(row, "name")
                        + " [#" + folderId + "]");

                    ids.Add(folderId);
                }

                var move = new Button {
                    Text = "Taşı",
                    Dock = DockStyle.Bottom,
                    Height = 42,
                    DialogResult = DialogResult.OK
                };

                dialog.Controls.Add(list);
                dialog.Controls.Add(move);

                if (dialog.ShowDialog(this) != DialogResult.OK ||
                    list.SelectedIndex < 0) return;

                await repo.SendAsync(HttpMethod.Post,
                    "documents/move.php", new {
                        id = id,
                        folder_id = ids[list.SelectedIndex]
                    });
            }

            await RefreshDocuments();
        }
    }
}
