<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('submission');
if(!empty($_SESSION['user_id']))
{
	$user_id			= $_SESSION['user_id'];
	
	/* 	First things that gets displayed on page:
		The Categories the user previously created. When clicked,, they display the posts 
		create by the user, with the option to delete, edit of view the comments 			*/
	
	// find out how many of each the user has contributed	
	$execution = db_query("Select * from writing_submissions where user_id='{$user_id}' and post_type='tutorial'");
	$num_tutorial = mysql_num_rows($execution);
	$execution = db_query("Select * from writing_submissions where user_id='{$user_id}' and post_type='review'");
	$num_review = mysql_num_rows($execution);
	$execution = db_query("Select * from writing_submissions where user_id='{$user_id}' and post_type='stories'");
	$num_story = mysql_num_rows($execution);
	
	html_head(SITE_TITLE); 
	?>
    


<a href="?view=tutorial">Tutorials</a><?PHP echo ' ('.$num_tutorial.')'; ?><br/>
<a href="?view=story">Stories/Fanfics</a><?PHP echo ' ('.$num_story.')'; ?><br/>
<a href="?view=review">reviews</a><?PHP echo ' ('.$num_review.')'; ?><br/>

	<?PHP
	
	$error_message = '';
	$error_message .= retrieve_user_post($user_id);
	$error_message .= execute_edit_post($user_id);
	$error_message .= display_editable_post($user_id);
	$error_message .= delete_user_post($user_id);
	$error_message .= display_post_comment($user_id);
	$error_message .= edit_post_comment($user_id);
	$error_message .= delete_post_comment($user_id);
	
	$error_message .= execute_edit_comment($user_id);

	echo $error_message;
	unset($execution, $name_and_category, $category, $id);
	
	global_unset(); // Lists of variables to unset
	?>

</body>
</html>
<?PHP

}
else
{
	db_close();
	redirect_to(DEFAULT_REDIRECT);
}

function retrieve_user_post($user_id)
{
	if (!empty($_GET['view']))// what type of submissions does the user want to view?
	{	
		$view = numbers_and_letters_only($_GET['view']);
		$query = '';
		
		switch ($view)
		{
			case 'tutorial':
				$query = "Select post_title, post_content, date_created, writing_submissions.submission_id, tags from writing_submissions, writing_tags 
				where user_id='{$user_id}' 
				and writing_submissions.submission_id = writing_tags.submission_id 				
				and post_type='tutorial'
				ORDER BY date_created DESC";
				break;
			case 'story':
				$query = "Select post_title, post_content, date_created, writing_submissions.submission_id, tags from writing_submissions, writing_tags 
				where user_id='{$user_id}' 
				and writing_submissions.submission_id = writing_tags.submission_id 				
				and post_type='review'
				ORDER BY date_created DESC";
				break;
			case 'review':
				$query = "Select post_title, post_content, date_created, writing_submissions.submission_id, tags from writing_submissions, writing_tags 
				where user_id='{$user_id}' 
				and writing_submissions.submission_id = writing_tags.submission_id 
				and post_type='stories'
				ORDER BY date_created DESC";
				break;	
			default:
				$query = "Select post_title, post_content, date_created, writing_submissions.submission_id, tags from writing_submissions, writing_tags 
				where user_id='{$user_id}' 
				and writing_submissions.submission_id = writing_tags.submission_id 
				and post_type='tutorial'
				ORDER BY date_created DESC";
				break;

		}
		// This first checks to see if the cat_id is really associated with the user
		$execute = db_query($query);
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{	
			// This prints out the post, along with the ability to Edit, Delete or View Comments
			while($results = mysql_fetch_assoc($execute))
			{
				$post_id = $results['submission_id'];	
			
				echo db_output($results['post_title']), "<br/>";
				echo db_output($results['post_content']), "<br/>";
				echo db_output($results['date_created']), "<br/>";
				echo db_output($results['tags']), "<br/>";
				
				echo "<a href='?edit={$post_id}'>Edit</a> ";
				echo "<a href='?delete={$post_id}'>Delete</a> ";
				echo "<a href='?comments={$post_id}'>View Comments</a> ";
			}
		}
		else
		{
			 $error_message = 'You have yet to post anything in this category.';
		}
		// This unsets the variables used in this block
		unset($selected_category_id, $execute, $execution, $results, $post_id);	
		db_close();
		
		return $error_message;
	}	
}

function execute_edit_post ($user_id)
{
	if(!empty($_POST['edit_post_submit'])) // The user decides to edit their post
	{		
		// This is sanitized because user can manipulate this using TamperData for Firefox
		$post_id		= numbers_and_letters_only($_POST['post_id']);		
			
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id. 
		// This had to be done because the UPDATE statement (Line 183) only checks the userId and PostId
		// Not including this will allow the user to select a category that doesn't belong to them
		$execute = db_query("Select submission_id from writing_submissions where user_id='{$user_id}' and submission_id='{$post_id}'");

		$anything_returned = mysql_num_rows($execute);
	
		// Moved this up here to validate whether or not the user left the feilds blank
		$title				= max_length($_POST['post_title'], MAX_LENGTH_TITLE); 
		$content			= content_validation($_POST['post_content'], MAX_LENGTH_CONTENT);
		$tags				= max_length($_POST['post_tags'], MAX_LENGTH_TAGS);
		$type				= max_length($_POST['post_type'], MAX_LENGTH_SUBMISSION_TYPE);
		
		// This is the part where the progam authenticates the user using the password he entered
		$password			= sha1(PADDED_PASSWORD_FRONT.$_POST['user_pass'].PADDED_PASSWORD_BACK);
		
		db_connect ('user'); // Must reconnect to get username table	
		$execution = db_query("SELECT hash_password FROM member_person WHERE hash_password='{$password}' AND id='{$user_id}'");
		$compare_password_to = mysql_fetch_array($execution);
			
		db_connect ('submission');	// then connect back to subissions db
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0' && $compare_password_to['hash_password'] == $password && !empty($_POST['post_title']) && !empty($_POST['post_content']) && !empty($_POST['post_tags']))
		{	
			// These are values generated by the program
			date_default_timezone_set  (DEFAULT_TIME_ZONE);		
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
						
			// Get everything the user submitted on the edit form
			$comments_enabled	= (int) numbers_only($_POST['comments_enabled']);
			$ratings_enabled	= (int) numbers_only($_POST['ratings_enabled']);
			$visible			= (int) numbers_only($_POST['visible']);
			
			switch ($ratings_enabled)
			{
				case '0':
					$ratings_enabled = '0';
					break;
		
				case '1':
					$ratings_enabled = '1';
					break;		
				
				default:
					$ratings_enabled = '1';
					break;
				
			}
			switch ($comments_enabled)
			{
				case '0':
					$comments_enabled = '0';
					break;
		
				case '1':
					$comments_enabled = '1';
					break;		
				
				default:
					$comments_enabled = '1';
					break;
				
			}
			switch ($visible)
			{
				case '0':
					$visible = '0';
					break;
		
				case '1':
					$visible = '1';
					break;		
				
				default:
					$visible = '1';
					break;
				
			}
			switch ($type)
			{
				case 'tutorial':
					$type = 'tutorial';
					break;
		
				case 'review':
					$type = 'review';
					break;	
					
				case 'stories':
					$type = 'stories';
					break;		
				
				default:
					$type = 'tutorial';
					break;
				
			}
						
			db_query("Update writing_submissions, writing_tags set 
			post_title 		= '{$title}',
			post_content 	= '{$content}', 
			date_edited 	= '{$date_created}', 
			post_type		= '{$type}',
			user_id			= '{$user_id}',
			writing_tags.tags		= '{$tags}',
			ip_address		= '{$ip_address}',
			ratings_enabled	= '{$ratings_enabled}',
			comments_enabled = '{$comments_enabled}',								
			visible			=  {$visible}
			where writing_submissions.submission_id = writing_tags.submission_id
			AND user_id='{$user_id}' AND writing_submissions.submission_id='{$post_id}'");
				
			$error_message = 'Edit was successful';
		}
		else // If the password doesn't match
		{
			$message = 'Edit submission failed. Please Re-Check the Following:<br/>';
			$message .= (($compare_password_to['hash_password'] == $password) ? '' : 'Password incorrect<br/>');
	
			switch (empty($_POST['post_title']))
			{
				case 0:
					break;
				case 1:
					$message .= 'Title not set<br/>';
				default:
					break;
			}
			switch (empty($_POST['post_content']))
			{
				case 0:
					break;
				case 1:
					$message .= 'Content not set<br/>';
				default:
					break;
			}
			switch (empty($_POST['post_tags']))
			{
				case 0:
					break;
				case 1:
					$message .= 'Tags not set<br/>';
				default:
					break;
			}
			$error_message = $message;
		?>	
		   			<form name="form1" method="post" action="updel.php">
		  	<table width="879">
            <?PHP
			// Select all the post the user requested along with other values the user can edit
			$execution = db_query("Select 
			post_title, 
			post_content, 
			date_created, 
			writing_tags.tags, 
			ratings_enabled, 
			comments_enabled, 
			visible
			from writing_submissions, writing_tags
			where writing_submissions.submission_id = writing_tags.submission_id
			AND user_id = '{$user_id}' and writing_submissions.submission_id = '{$post_id}'");
											
			$results = mysql_fetch_assoc($execution);
											
			// Then prepare them for editting by plugging them into these values
			$post_title 	= $_POST['post_title'];
			$post_content 	= $_POST['post_content'];
			$date_created 	= prepare_for_edit($results['date_created']);
			$tags 			= $_POST['post_tags'];
			$ratings_enabled = numbers_only($results['ratings_enabled']);
			$comments_enabled = numbers_only($results['comments_enabled']);			
			$visible 		= numbers_only($results['visible']);
			?>

			<tr>
			<td>Title</td>
			<td>
			<input name="post_title" type="text" id="textfield" size="90" value="<?PHP	echo $post_title; ?>">
			<input type="hidden" name="post_id" id="hiddenField" value="<?PHP echo $post_id ?>"/>
			</td>
			</tr>
			<tr>
			<td>Content</td>
			<td><textarea name="post_content" id="post_content" cols="90" rows="10"><?PHP echo $post_content; ?></textarea></td>
			</tr>
			<tr>
			<td>Tags</td>
			<td><input name="post_tags" type="text" id="textfield2" size="90" value="<?PHP echo $tags; ?>"></td>
			</tr>
            <tr>
           	<td width="131">Post Under: </td>
			<td width="736">
			<select name="post_type" id="post_type">
	        <option value="tutorial">Tutorial</option>
    	    <option value="review">Review</option>
	        <option value="stories">Fanfiction/Creative Writing</option>
		    </select>
    		</td>
            </tr>
			<tr>
			<td>Comments Enabled?</td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($comments_enabled == 1)
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" checked/>Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0"/>No';
			}
			else
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" />Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0" checked/>No';
			}
			?>
			</td>
			</tr>
			<tr>
			<td>Ratings Enabled? </td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($ratings_enabled == 1)
			{
				echo '<input type="radio" name="ratings_enabled" id="radio3" value="1" checked>Yes';
				echo '<input type="radio" name="ratings_enabled" id="radio4" value="0">No';
			}
			else
			{
				echo '<input type="radio" name="ratings_enabled" id="radio3" value="1">Yes';
				echo '<input type="radio" name="ratings_enabled" id="radio4" value="0" checked>No';
			}
			?>
			</td>
			</tr>
			<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
			</tr>
			<tr>
			<td>Visible ?</td>
			<td>
			<?PHP 
			// Select the value which the user choose initiatelly   
			if ($visible == 1)
			{
				echo '<input type="radio" name="visible" id="radio7" value="1" checked>Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0">No';
			}
			else
			{
				echo '<input type="radio" name="visible" id="radio7" value="1">Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0" checked>No';
			}
								
			?>
			</td>
			</tr>
			<tr>
			<td>Enter Password:</td>
			<td><input name="password" type="password" id="textfield3" size="30"></td>
			</tr>
			<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
			</tr>    
			<tr>
			<td colspan="2"><input type="submit" name="edit_post_submit" id="button" value="Submit"></td>
			</tr>
		  	</table>
			</form>
		<?PHP
		
		}
	unset($category_id, $password, $date_created, $ip_address, $execution, $compare_password_to, $execute, $results,
	$title,	$content, $tags, $comments_enabled, $ratings_enabled, $visible, $post_id, $execution, $display_order);
	db_close();
	
	return $error_message;
	}
}
function display_editable_post ($user_id)
{
	if (!empty($_GET["edit"])) // This takes the user to page for editing posts they made
	{
							
		$post_id = numbers_and_letters_only($_GET["edit"]); // filters out all non-number values
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id

		$execute = db_query("Select submission_id from writing_submissions where user_id='{$user_id}' and submission_id='{$post_id}'");

		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{

			?>
   			<form name="form1" method="post" action="updel.php">
		  	<table width="879">
            <?PHP
			// Select all the post the user requested along with other values the user can edit
			$execution = db_query("Select 
			post_title, 
			post_content, 
			date_created, 
			writing_tags.tags, 
			ratings_enabled, 
			comments_enabled, 
			visible
			from writing_submissions, writing_tags
			where writing_submissions.submission_id = writing_tags.submission_id
			AND user_id = '{$user_id}' and writing_submissions.submission_id = '{$post_id}'");
											
			$results = mysql_fetch_assoc($execution);
											
			// Then prepare them for editting by plugging them into these values
			$post_title 	= prepare_for_edit($results['post_title']);
			$post_content 	= content_revert($results['post_content']);
			$date_created 	= prepare_for_edit($results['date_created']);
			$tags 			= prepare_for_edit($results['tags']);
			$ratings_enabled = numbers_only($results['ratings_enabled']);
			$comments_enabled = numbers_only($results['comments_enabled']);			
			$visible 		= numbers_only($results['visible']);
			?>

			<tr>
			<td>Title</td>
			<td>
			<input name="post_title" type="text" id="textfield" size="90" value="<?PHP	echo $post_title; ?>">
			<input type="hidden" name="post_id" id="hiddenField" value="<?PHP echo $post_id ?>"/>
			</td>
			</tr>
			<tr>
			<td>Content</td>
			<td><textarea name="post_content" id="post_content" cols="90" rows="10"><?PHP echo $post_content; ?></textarea></td>
			</tr>
			<tr>
			<td>Tags</td>
			<td><input name="post_tags" type="text" id="textfield2" size="90" value="<?PHP echo $tags; ?>"></td>
			</tr>
            <tr>
           	<td width="131">Post Under: </td>
			<td width="736">
			<select name="post_type" id="post_type">
	        <option value="tutorial">Tutorial</option>
    	    <option value="review">Review</option>
	        <option value="stories">Fanfiction/Creative Writing</option>
		    </select>
    		</td>
            </tr>
			<tr>
			<td>Comments Enabled?</td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($comments_enabled == 1)
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" checked/>Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0"/>No';
			}
			else
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" />Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0" checked/>No';
			}
			?>
			</td>
			</tr>
			<tr>
			<td>Ratings Enabled? </td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($ratings_enabled == 1)
			{
				echo '<input type="radio" name="ratings_enabled" id="radio3" value="1" checked>Yes';
				echo '<input type="radio" name="ratings_enabled" id="radio4" value="0">No';
			}
			else
			{
				echo '<input type="radio" name="ratings_enabled" id="radio3" value="1">Yes';
				echo '<input type="radio" name="ratings_enabled" id="radio4" value="0" checked>No';
			}
			?>
			</td>
			</tr>
			<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
			</tr>
			<tr>
			<td>Visible ?</td>
			<td>
			<?PHP 
			// Select the value which the user choose initiatelly   
			if ($visible == 1)
			{
				echo '<input type="radio" name="visible" id="radio7" value="1" checked>Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0">No';
			}
			else
			{
				echo '<input type="radio" name="visible" id="radio7" value="1">Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0" checked>No';
			}
								
			?>
			</td>
			</tr>
			<tr>
			<td>Enter Password:</td>
			<td><input name="password" type="password" id="textfield3" size="30"></td>
			</tr>
			<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
			</tr>    
			<tr>
			<td colspan="2"><input type="submit" name="edit_post_submit" id="button" value="Submit"></td>
			</tr>
		  	</table>
			</form>
		
			<?PHP											 
		}
		else  // if the user tried to change the category_id using something like tamperedit
		{
			$error_message = 'An Error has occured. The Category cannot be found.';
		}
		// Then unset all the values used by this block
		unset($post_id, $execute, $execution, $results, $category_id, $post_title, $post_content, $date_created, $tags, 
		$ratings_enabled, $comments_enabled, $visible, $post_id);
		db_close();
		
		return $error_message;
		
	} // Closing tag of POST EDIT
}
function delete_user_post ($user_id)
{
	if (!empty($_GET["delete"])) // This deletes the post made by the user
	{
		$delete_post =  numbers_and_letters_only($_GET["delete"]);
		
		// This block makes sure that even if the user user tampers with the submission_id, nothing will happen if the 
		// submission_id isn't associate with his user_id
		$execute = db_query("Select submission_id 
		from writing_submissions 
		where user_id='{$user_id}' and submission_id='{$delete_post}'");
	
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the submission_id belongs to the user	
		if($anything_returned != '0')
		{
			// Delete the post made by the user
			db_query("Delete writing_flags.*, writing_tags.*, writing_votes.*, writing_submissions.* 

						from 
						writing_submissions, writing_flags, writing_tags, writing_votes 
						
						where 
						writing_submissions.submission_id = writing_flags.submission_id
						AND writing_submissions.submission_id = writing_tags.submission_id
						AND writing_submissions.submission_id = writing_votes.submission_id
						AND user_id = '{$user_id}' and writing_submissions.submission_id='{$delete_post}'");
			
			// and delete any comment made under that post
			db_query("Delete writing_comment.*, writing_commentvotes.* 
			
						from 
						writing_comment, writing_commentvotes 
						
						where 
						writing_comment.id = writing_commentvotes.comment_id
						AND user_id = '{$user_id}' and post_id_origin='{$delete_post}'");
			
			$error_message = 'Deletion was a success.';
		}
		else
		{
			$error_message = 'An error has occured. Post was not Deleted';
		}
		unset($delete_post, $execute);
		db_close();
		return $error_message;
	}
}
function display_post_comment($user_id)
{
	if (!empty($_GET["comments"])) // This prints out the post and comments associated with the user
	{
		$view_comments =  numbers_and_letters_only($_GET["comments"]);
	
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id
		$execute = db_query("Select submission_id from writing_submissions where user_id='{$user_id}' and submission_id='{$view_comments}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Output the Post created by the user first
			$execution = db_query("Select post_title, post_content, date_created, writing_tags.tags, writing_submissions.submission_id
					from writing_submissions, writing_tags
					where writing_submissions.submission_id = writing_tags.submission_id
					AND user_id = '{$user_id}' and writing_submissions.submission_id='{$view_comments}' LIMIT 1");
						
			while ($results = mysql_fetch_assoc($execution))
			{
				echo db_output($results['post_title']), "<br/>";
				echo db_output($results['post_content']), "<br/>";
				echo db_output($results['date_created']), "<br/>";
				echo db_output($results['tags']), "<br/>";									
			}
						
			// Then output all the comments made under the posts, along with the option to edit or delete the comments
			$execution = db_query("Select id, comment_content, date_created, date_edited, user_id, replying_to_comment, post_id_origin, ip_address, rating, total_votes
					from writing_comment, writing_commentvotes 
					where writing_comment.id = writing_commentvotes.comment_id
					AND post_id_origin='{$view_comments}' Order BY date_created DESC");
			
			echo "<div>";
			while ($results = mysql_fetch_assoc($execution))
			{
				$comment_id =$results['id'];
			
				echo "<br/>Comment: ", db_output($results['comment_content'])."<br/>";
				echo "Date: ", db_output($results['date_created'])."<br/>";
				echo "UserID: ",db_output($results['user_id'])."<br/>";
				echo "Replying to: ",db_output($results['replying_to_comment'])."<br/>";
				echo "Post Origin: ",db_output($results['post_id_origin'])."<br/>";
				echo "IP ADRES: ",db_output($results['ip_address'])."<br/>";
				echo "RATING: ",db_output($results['rating'])."<br/>";
				echo "Edited: ",db_output($results['date_edited'])."<br/>";
						
				echo "<a href='updel.php?edit_comment={$comment_id}'>Edit</a> ";
				echo "<a href='updel.php?del_comment={$comment_id}'>Delete</a><br/>";
						
			}
			echo "</div>";
		}
		else
		{
			$error_message = 'An error has occured';
		}
		unset($view_comments, $execute, $execution, $results, $comment_id);
		db_close();	
		return $error_message;
	}
}

function edit_post_comment ($user_id)
{
	if (!empty($_GET['edit_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_edited = numbers_and_letters_only($_GET['edit_comment']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from writing_comment where user_id='{$user_id}' and id='{$comment_to_be_edited}'");

		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Select the comment the user chose to edit and plug in those values into the form
			$execution = db_query("Select comment_content from writing_comment 
											where user_id='{$user_id}' and id='{$comment_to_be_edited}'");
											
			$results = mysql_fetch_assoc($execution);
		
		?>
				<form id="form1" name="form1" method="post" action="updel.php">
				  <label>
				  <textarea name="revised_comment" id="textarea" cols="45" rows="5"><?PHP echo $results['comment_content']; ?></textarea>
				  </label>
				  <label> 
				  <input type="hidden" name="comment_id" id="hiddenField2" value="<?PHP echo $comment_to_be_edited; ?>"/>
				  <br />
				  Leave edit by stamp 
				  <input type="checkbox" name="apply_trace_of_edit" id="checkbox" value="1" checked/>
				  <br />
				  <input type="submit" name="alter_comment" id="button" value="Submit" />
				  </label>
				</form>
	
	<?PHP	
		}
		
		else
		{
			$error_message = 'An error has occured. Comment cannot be found';
		}
		unset($comment_to_be_edited, $execute, $execution, $results);
		db_close();
		return $error_message;
	}

}

function delete_post_comment ($user_id)
{
	if (!empty($_GET['del_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_deleted = numbers_and_letters_only($_GET['del_comment']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from writing_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
		
			//Find the mother_comment first, to avoid deleting comments from other unrelated posts
			$execution = db_query("Select is_mother, replying_to_comment 
											from writing_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
			
			$results = mysql_fetch_assoc ($execution);
			
			// Only delete the comment the user selected
			db_query("Delete from writing_comment
							where writing_comment.user_id = '{$user_id}' and writing_comment.id='{$comment_to_be_deleted}'");

			// Delete all the votes associate with the comment that was just deleted
			// This statement has a huge vunerability, which is patched thanks to $anything_returned safeguard
			db_query("Delete from writing_commentvotes
							where comment_id='{$comment_to_be_deleted}'");
			
			/* If the is_mother value is zero and replying_to_comment is zero as well
				then that means, the comment is replying to the actual post itself.
				Making it a ROOT COMMENT
				
				Delete any comments that might've been made under it
				
				Comment root mother determine which post the comment was made in
			*/
			// It's not a mother and it's not replying to any comments
			if ($results['is_mother'] == 0 && $results['replying_to_comment'] == 0)
			{
				db_query("Delete from writing_comment 
								where user_id = '{$user_id}' and comment_root_mother='{$comment_to_be_deleted}' ");								
			}
			
			/* If the [is_mother] value is one and [replying_to_comment] is zero 
				then that means, it's a comment replying to another comment and it's the first one made
				
				Delete only the comments made under this one particular comment
				
				post
					-comment
						- reply to comment 1		X Selected for deletion
							- reply to comment 2	X Gets deleted
							- reply to comment 2	X Gets deleted
						- reply to comment 1
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
						- reply to comment 
					-comment
					-comment
					-comment
			*/
			else if($results['is_mother'] == 1 && $results['replying_to_comment'] != 0)
			{
				db_query("Delete from writing_comment 
								where user_id = '{$user_id}' and replying_to_comment={$results['replying_to_comment']} ");		
			}
		}
			
		else
		{
			$error_message = 'An error has occured. Comment was not deleted.';
		}
		unset($comment_to_be_deleted, $execute, $execution, $results);
		db_close();
		return $error_message;
	}

}
function execute_edit_comment($user_id)
{

	if (!empty($_POST['alter_comment']))
	{
		$comment_to_be_altered = numbers_and_letters_only($_POST['comment_id']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from writing_comment where user_id='{$user_id}' and id='{$comment_to_be_altered}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Sanitize the revised text for the comment field
			$revised_comment = max_length($_POST['revised_comment'], MAX_LENGTH_COMMENT);
			// initiate the update_text value
			$update_text = "";
			// This allows the user to let people know they alter the comment
			$apply_trace_of_edit = numbers_only($_POST['apply_trace_of_edit']);
			
			// Gets the current date
			$current_date = DEFAULT_TIME. TIME_ZONE_PREFIX;
			
			// If the user chooses to let people know they editted their comment, do so
			if ($apply_trace_of_edit == 1)
			{
				$update_text = "<br/>Comment edited on: ". $current_date ;
			}
			else
			{
				$update_text ="";
			}
			
			// Update the comment entry
			db_query("Update writing_comment set 
							comment_content 		= '{$revised_comment}',
							date_edited				= '{$update_text}'
							
							where user_id='{$user_id}' AND id='{$comment_to_be_altered}'");
							
			$error_message = 'comment was edited successfully';
		}
		else
		{
			$error_message = 'An Error has occured. The comment does not exists';
		}
		unset($comment_id, $revised_comment, $update_text, $apply_trace_of_edit, $current_date);
		db_close();	
		return $error_message;		
	}
	
}
?>
