using System;
using System.Drawing;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    public partial class DashboardForm
    {
        private void ConfigureDocumentsNavigation()
        {
            var button = new Button {
                Text = "Dosyalar ve Belgeler",
                Size = new Size(170, 44),
                Location = new Point(15, 210)
            };

            StyleAction(button, Color.FromArgb(53, 91, 209));

            button.Click += (s, e) => {
                using (var form = new DocumentsWorkspace(sessionToken))
                    form.ShowDialog(this);
            };

            pnlMenu.Controls.Add(button);
        }
    }

    internal sealed partial class DocumentsWorkspace : Form
    {
        private readonly AuthorizationRepository repo;
        private readonly TextBox search = new TextBox { Width = 280 };
        private readonly Label status = new Label { Dock = DockStyle.Fill };
        private readonly DataGridView grid = new DataGridView {
            Dock = DockStyle.Fill,
            ReadOnly = true,
            MultiSelect = false,
            AllowUserToAddRows = false,
            AllowUserToDeleteRows = false,
            RowHeadersVisible = false,
            BackgroundColor = Color.White,
            AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill,
            SelectionMode = DataGridViewSelectionMode.FullRowSelect
        };

        public DocumentsWorkspace(string token)
        {
            repo = new AuthorizationRepository(token);
            documentToken = token;

            Text = "VYRON | Dosyalar ve Belgeler";
            ClientSize = new Size(1000, 620);
            MinimumSize = new Size(800, 500);
            StartPosition = FormStartPosition.CenterParent;
            BackColor = Color.FromArgb(245, 247, 250);
            Font = new Font("Segoe UI", 10);

            var layout = new TableLayoutPanel {
                Dock = DockStyle.Fill,
                ColumnCount = 1,
                RowCount = 4,
                Padding = new Padding(20)
            };

            layout.RowStyles.Add(new RowStyle(SizeType.Absolute, 60));
            layout.RowStyles.Add(new RowStyle(SizeType.Absolute, 95));
            layout.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            layout.RowStyles.Add(new RowStyle(SizeType.Absolute, 35));

            var title = new Label {
                Text = "Dosyalar ve Belgeler",
                Font = new Font("Segoe UI", 24, FontStyle.Bold),
                ForeColor = Color.FromArgb(26, 38, 64),
                Dock = DockStyle.Fill
            };

            var actions = new FlowLayoutPanel {
                Dock = DockStyle.Fill
            };

            var refresh = new Button {
                Text = "Yenile",
                Width = 100,
                Height = 35,
                BackColor = Color.FromArgb(53, 91, 209),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            refresh.Click += async (s, e) => await RefreshDocuments();
            actions.Controls.Add(search);
            actions.Controls.Add(refresh);
            AddDocumentActions(actions);

            grid.Columns.Add("id", "ID");
            grid.Columns.Add("name", "Belge adi");
            grid.Columns.Add("type", "Dosya turu");
            grid.Columns.Add("size", "Boyut (KB)");
            grid.Columns.Add("date", "Yukleme tarihi");

            layout.Controls.Add(title, 0, 0);
            layout.Controls.Add(actions, 0, 1);
            layout.Controls.Add(grid, 0, 2);
            layout.Controls.Add(status, 0, 3);

            Controls.Add(layout);
            ConfigureFolderPanel(layout);

            Shown += async (s, e) => await RefreshDocuments();
        }

        private async Task RefreshDocuments()
        {
            try
            {
                status.Text = "Belgeler yukleniyor...";
                var result = await repo.SendAsync(
                    HttpMethod.Get,
                    "documents/list.php?q=" +
                    Uri.EscapeDataString(search.Text.Trim()) + (activeFolder >= 0 ? "&folder_id=" + activeFolder : "")
                );

                var rows = AuthorizationRepository.Rows(
                    result, "documents");

                grid.Rows.Clear();

                foreach (var row in rows)
                {
                    grid.Rows.Add(
                        AuthorizationRepository.Value(row, "id"),
                        AuthorizationRepository.Value(row, "original_name"),
                        AuthorizationRepository.Value(row, "mime_type"),
                        Math.Round(Convert.ToDouble(
                            AuthorizationRepository.Value(row, "file_size")) / 1024, 1),
                        AuthorizationRepository.Value(row, "created_at")
                    );
                }

                status.Text = rows.Count + " belge bulundu.";
            }
            catch (Exception ex)
            {
                status.Text = ex.Message;
            }
        }
    }
}
