using System;
using System.Collections.Generic;
using System.Linq;
using System.Text;
using System.Threading.Tasks;

namespace VYRON.Desktop
{
    internal static class UserValidator
    {
        public static bool HasRequiredFields(UserDetail user)
        {
            return !string.IsNullOrWhiteSpace(user.first_name)
                && !string.IsNullOrWhiteSpace(user.last_name)
                && !string.IsNullOrWhiteSpace(user.username)
                && !string.IsNullOrWhiteSpace(user.email);
        }
        public static bool HasRequiredCreateFields(string firstName, string lastName,
    string username, string email, string password)
        {
            return !string.IsNullOrWhiteSpace(firstName)
                && !string.IsNullOrWhiteSpace(lastName)
                && !string.IsNullOrWhiteSpace(username)
                && !string.IsNullOrWhiteSpace(email)
                && !string.IsNullOrWhiteSpace(password);
        }
    }
}