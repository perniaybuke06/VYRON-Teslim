using System;
using System.IO;
using System.Drawing;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    internal sealed partial class DocumentsWorkspace
    {
        private string documentToken;
        private bool documentBusy;

        private static readonly HttpClient documentClient =
            new HttpClient(new HttpClientHandler {
                AllowAutoRedirect = false
            }) {
                Timeout = TimeSpan.FromMinutes(2)
            };

        private const string DocumentUrl =
            "http://localhost/vyron/api/documents/";

        private void AddDocumentActions(FlowLayoutPanel panel)
        {
            panel.Controls.Add(DocumentButton("Önizle", Color.DarkSlateBlue, PreviewDocument));
            panel.Controls.Add(DocumentButton("Ad değiştir", Color.SteelBlue, RenameDocument));
            panel.Controls.Add(DocumentButton(
                "Dosya yükle", Color.SeaGreen, UploadDocument));

            panel.Controls.Add(DocumentButton(
                "İndir", Color.FromArgb(53, 91, 209), DownloadDocument));

            panel.Controls.Add(DocumentButton(
                "Sil", Color.Firebrick, DeleteDocument));
        }

        private Button DocumentButton(
            string text, Color color, Func<Task> action)
        {
            var button = new Button {
                Text = text,
                AutoSize = true,
                Height = 35,
                BackColor = color,
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat
            };

            button.Click += async (s, e) => {
                if (documentBusy) return;
                documentBusy = true;

                try {
                    await action();
                }
                catch (Exception ex) {
                    MessageBox.Show(this, ex.Message,
                        "VYRON", MessageBoxButtons.OK,
                        MessageBoxIcon.Warning);
                }
                finally {
                    documentBusy = false;
                }
            };

            return button;
        }

        private long SelectedDocumentId()
        {
            if (grid.SelectedRows.Count != 1)
                throw new InvalidOperationException(
                    "Önce bir belge seçin.");

            return Convert.ToInt64(
                grid.SelectedRows[0].Cells["id"].Value);
        }

        private HttpRequestMessage DocumentRequest(
            HttpMethod method, string endpoint)
        {
            var request = new HttpRequestMessage(
                method, DocumentUrl + endpoint);

            request.Headers.Authorization =
                new AuthenticationHeaderValue(
                    "Bearer", documentToken);

            return request;
        }

        private async Task UploadDocument()
        {
            using (var dialog = new OpenFileDialog())
            {
                dialog.Filter =
                    "Desteklenen belgeler|*.pdf;*.docx;*.xlsx;*.png;*.jpg;*.jpeg";

                if (dialog.ShowDialog(this) != DialogResult.OK)
                    return;

                var info = new FileInfo(dialog.FileName);

                if (info.Length == 0 ||
                    info.Length > 10 * 1024 * 1024)
                    throw new InvalidOperationException(
                        "Dosya boyutu 1 bayt ile 10 MB arasında olmalıdır.");

                using (var request = DocumentRequest(
                    HttpMethod.Post, "upload.php"))
                using (var content = new MultipartFormDataContent())
                using (var stream = File.OpenRead(dialog.FileName))
                {
                    content.Add(new StreamContent(stream),
                        "file", info.Name);

                    content.Add(new StringContent(Math.Max(0L, activeFolder).ToString()), "folder_id");

                    request.Content = content;

                    using (var response =
                        await documentClient.SendAsync(request))
                    {
                        if (!response.IsSuccessStatusCode)
                            throw new InvalidOperationException(
                                "Yükleme başarısız. HTTP " +
                                (int)response.StatusCode);
                    }
                }

                await RefreshDocuments();
                MessageBox.Show(this, "Dosya başarıyla yüklendi.");
            }
        }

        private async Task DownloadDocument()
        {
            long id = SelectedDocumentId();

            using (var dialog = new SaveFileDialog())
            {
                dialog.FileName = Path.GetFileName(
                    Convert.ToString(
                        grid.SelectedRows[0].Cells["name"].Value));

                dialog.OverwritePrompt = true;

                if (dialog.ShowDialog(this) != DialogResult.OK)
                    return;

                using (var request = DocumentRequest(
                    HttpMethod.Get, "download.php?id=" + id))
                using (var response =
                    await documentClient.SendAsync(request))
                {
                    response.EnsureSuccessStatusCode();

                    var bytes =
                        await response.Content.ReadAsByteArrayAsync();

                    File.WriteAllBytes(dialog.FileName, bytes);
                }

                MessageBox.Show(this, "Belge başarıyla indirildi.");
            }
        }

        private async Task DeleteDocument()
        {
            long id = SelectedDocumentId();

            if (MessageBox.Show(this,
                "Seçilen belge silinsin mi?",
                "Silme onayı",
                MessageBoxButtons.YesNo,
                MessageBoxIcon.Warning,
                MessageBoxDefaultButton.Button2)
                != DialogResult.Yes)
                return;

            await repo.SendAsync(
                HttpMethod.Post,
                "documents/delete.php",
                new { id = id });

            await RefreshDocuments();
        }
    }
}
