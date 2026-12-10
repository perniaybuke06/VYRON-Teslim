using System;
using System.Collections.Generic;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using System.Net.Http;

namespace VYRON.Desktop
{
    internal sealed class UsersService
    {
        private readonly UsersRepository repository = new UsersRepository();
        public Task<UsersRepository.EditResponse> DeleteAsync(string token, int id)
        {
            return repository.SendEditAsync(
                HttpMethod.Delete, "delete.php", token, new { id = id });
        }
        public async Task<UsersRepository.EditResponse> UpdateAsync(
            string token, UserDetail user)
        {

            if (!UserValidator.HasRequiredFields(user))
            {
                return new UsersRepository.EditResponse
                {
                    success = false,
                    message = "Tüm alanları doldur."
                };
            }

            return await repository.SendEditAsync(
                HttpMethod.Put, "update.php", token, user);
        }
        public async Task<UsersRepository.CreateUserResponse> CreateAsync(
    string token, string firstName, string lastName,
    string username, string email, string password)
        {
            if (!UserValidator.HasRequiredCreateFields(firstName, lastName, username, email, password))
            {
                return new UsersRepository.CreateUserResponse
                {
                    success = false,
                    message = "Tüm alanları doldur."
                };
            }

            return await repository.CreateAsync(token, firstName, lastName, username, email, password);
        }
    }
}